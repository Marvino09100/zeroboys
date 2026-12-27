#!/bin/bash
# Macht aus einem Raspberry Pi eine Anzeige für das Werkstatt-Infosystem.
#
#   sudo bash einrichten.sh https://werkstatt.ihre-domain.de    einrichten oder Adresse ändern
#   sudo bash einrichten.sh --entfernen                         alles zurücknehmen
#
# Gedacht für Raspberry Pi OS auf Basis von Debian 12 und 13, am besten die Lite-Version.
# Der Pi startet danach ohne Desktop direkt in die Anzeige, installiert Sicherheitsupdates selbst
# und speichert keine Kundendaten. Das Skript darf mehrfach ausgeführt werden.
set -euo pipefail

BENUTZER=wis-tv
HEIM=/var/lib/wis-tv
sag() { printf '\n\033[1m%s\033[0m\n' "$*"; }
abbruch() { printf '\nFehler: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || abbruch 'Bitte mit "sudo bash einrichten.sh ..." starten.'
if ! command -v apt-get >/dev/null || ! command -v systemctl >/dev/null; then abbruch "Das Skript braucht Raspberry Pi OS oder Debian."; fi

if [ "${1:-}" = '--entfernen' ]; then
    systemctl disable --now wis-tv.service wis-tv-neustart.timer 2>/dev/null || true
    rm -f /etc/systemd/system/wis-tv.service /etc/systemd/system/wis-tv-neustart.service /etc/systemd/system/wis-tv-neustart.timer \
        /usr/local/bin/wis-tv-browser /etc/wis-tv.conf /etc/pam.d/wis-tv /etc/apt/apt.conf.d/52wis-tv /etc/systemd/journald.conf.d/wis-tv.conf \
        /etc/NetworkManager/conf.d/wis-tv.conf /etc/chromium/policies/managed/wis-tv.json /etc/chromium-browser/policies/managed/wis-tv.json
    systemctl daemon-reload
    if id "$BENUTZER" >/dev/null 2>&1; then userdel "$BENUTZER"; fi
    rm -rf "$HEIM"
    systemctl enable getty@tty1.service 2>/dev/null || true
    if [ -f /etc/systemd/system/display-manager.service ]; then systemctl set-default graphical.target; fi
    sag 'Entfernt. Bitte neu starten: sudo reboot'
    echo 'Den Fernseher zusätzlich im Werkstattsystem unter Verwaltung > Fernseher entfernen.'
    exit 0
fi

ADRESSE="${1:-}"
ADRESSE="${ADRESSE%%\?*}"
ADRESSE="${ADRESSE%/}"
[[ "$ADRESSE" =~ ^https://[A-Za-z0-9.-]+(:[0-9]{1,5})?$ ]] || abbruch 'Bitte die Adresse angeben, z. B.: sudo bash einrichten.sh https://werkstatt.ihre-domain.de'

sag '1/5  Verbindung zum Werkstattsystem prüfen'
command -v curl >/dev/null || { apt-get update -q; apt-get install -y -q curl; }
curl -fsS --max-time 20 "$ADRESSE/?p=tv" | grep -q 'id="bild"' \
    || abbruch "Unter $ADRESSE antwortet kein Werkstattsystem ab Version 1.7.0. Adresse, Internet und Uhrzeit des Pi prüfen."
echo 'In Ordnung.'

sag '2/5  Programme installieren (dauert einige Minuten)'
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
verfuegbar() { [ "$(LC_ALL=C apt-cache policy "$1" 2>/dev/null | awk '/Candidate:/ {print $2}')" != '(none)' ] && [ -n "$(apt-cache policy "$1" 2>/dev/null)" ]; }
if verfuegbar chromium; then BROWSER=chromium; elif verfuegbar chromium-browser; then BROWSER=chromium-browser; else abbruch 'Der Browser Chromium ist nicht verfügbar.'; fi
PAKETE=("$BROWSER")
if verfuegbar "$BROWSER-sandbox"; then PAKETE+=("$BROWSER-sandbox"); fi # ohne das Paket startet der Browser je nach System nicht
apt-get install -y -q --no-install-recommends "${PAKETE[@]}" cage curl libpam-systemd dbus-user-session fonts-dejavu-core fonts-noto-core unattended-upgrades ca-certificates

sag '3/5  Anzeige einrichten'
# Eigener Benutzer ohne Passwort und ohne Administratorrechte
id "$BENUTZER" >/dev/null 2>&1 || useradd --system --create-home --home-dir "$HEIM" --shell /usr/sbin/nologin "$BENUTZER"
chmod 700 "$HEIM"
for gruppe in video render input; do
    if getent group "$gruppe" >/dev/null; then usermod -aG "$gruppe" "$BENUTZER"; fi
done
printf 'WIS_ADRESSE=%s\n' "$ADRESSE" > /etc/wis-tv.conf

cat > /usr/local/bin/wis-tv-browser <<'ENDE'
#!/bin/bash
# Startet den Browser im Vollbild. Wartet vorher kurz auf das Netzwerk, sonst lädt der Browser später selbst nach.
while [ "$SECONDS" -lt 60 ]; do
    curl -fsS --max-time 5 -o /dev/null "$WIS_ADRESSE/assets/tv.js" && break
    sleep 2
done
BROWSER=$(command -v chromium || command -v chromium-browser)
exec "$BROWSER" --kiosk --ozone-platform=wayland --user-data-dir="$HOME/browser" --disk-cache-size=20000000 \
    --no-first-run --no-default-browser-check --noerrdialogs --disable-session-crashed-bubble --hide-crash-restore-bubble \
    --password-store=basic --disable-features=Translate --disable-pinch --autoplay-policy=user-gesture-required \
    "$WIS_ADRESSE/?p=tv"
ENDE
chmod 755 /usr/local/bin/wis-tv-browser

# Der Browser darf nur das Werkstattsystem öffnen
for ordner in /etc/chromium /etc/chromium-browser; do
    mkdir -p "$ordner/policies/managed"
    cat > "$ordner/policies/managed/wis-tv.json" <<ENDE
{
  "URLBlocklist": ["*"],
  "URLAllowlist": ["$ADRESSE"],
  "DeveloperToolsAvailability": 2,
  "DownloadRestrictions": 3,
  "PasswordManagerEnabled": false,
  "AutofillAddressEnabled": false,
  "AutofillCreditCardEnabled": false,
  "BrowserSignin": 0,
  "SyncDisabled": true,
  "TranslateEnabled": false,
  "MetricsReportingEnabled": false,
  "BackgroundModeEnabled": false
}
ENDE
done

cat > /etc/pam.d/wis-tv <<'ENDE'
auth     required pam_unix.so nullok
account  required pam_unix.so
session  required pam_unix.so
session  required pam_systemd.so
ENDE

cat > /etc/systemd/system/wis-tv.service <<ENDE
[Unit]
Description=Anzeige Werkstatt-Infosystem
After=systemd-user-sessions.service plymouth-quit-wait.service network-online.target dbus.socket systemd-logind.service
Wants=network-online.target dbus.socket systemd-logind.service
Conflicts=getty@tty1.service
After=getty@tty1.service
StartLimitIntervalSec=0

[Service]
Type=simple
User=$BENUTZER
PAMName=wis-tv
WorkingDirectory=$HEIM
EnvironmentFile=/etc/wis-tv.conf
Environment=XDG_SESSION_TYPE=wayland
ExecStart=/usr/bin/cage -d -- /usr/local/bin/wis-tv-browser
Restart=always
RestartSec=5
TTYPath=/dev/tty1
TTYReset=yes
TTYVHangup=yes
TTYVTDisallocate=yes
StandardInput=tty-fail
StandardOutput=journal
StandardError=journal
UtmpIdentifier=tty1
UtmpMode=user

[Install]
WantedBy=multi-user.target
ENDE

# Jede Nacht neu starten, damit ein aktualisierter Browser auch benutzt wird
cat > /etc/systemd/system/wis-tv-neustart.service <<'ENDE'
[Unit]
Description=Anzeige Werkstatt-Infosystem neu starten

[Service]
Type=oneshot
ExecStart=/usr/bin/systemctl try-restart wis-tv.service
ENDE
cat > /etc/systemd/system/wis-tv-neustart.timer <<'ENDE'
[Unit]
Description=Anzeige Werkstatt-Infosystem jede Nacht neu starten

[Timer]
OnCalendar=*-*-* 04:30:00

[Install]
WantedBy=timers.target
ENDE

sag '4/5  Sicherheitsupdates und Netzwerk'
# shellcheck disable=SC2016  # ${distro_codename} ersetzt unattended-upgrades selbst
printf '%s\n' \
    'APT::Periodic::Update-Package-Lists "1";' \
    'APT::Periodic::Unattended-Upgrade "1";' \
    'APT::Periodic::AutocleanInterval "7";' \
    'Unattended-Upgrade::Origins-Pattern {' \
    '    "origin=Debian,codename=${distro_codename},label=Debian";' \
    '    "origin=Debian,codename=${distro_codename}-security,label=Debian-Security";' \
    '    "origin=Raspbian,codename=${distro_codename}";' \
    '    "origin=Raspberry Pi Foundation,codename=${distro_codename}";' \
    '};' \
    'Unattended-Upgrade::Remove-Unused-Dependencies "true";' \
    'Unattended-Upgrade::Automatic-Reboot "true";' \
    'Unattended-Upgrade::Automatic-Reboot-WithUsers "true";' \
    'Unattended-Upgrade::Automatic-Reboot-Time "04:00";' > /etc/apt/apt.conf.d/52wis-tv
# WLAN nicht schlafen legen, sonst reißt die Verbindung ab
if [ -d /etc/NetworkManager ]; then
    mkdir -p /etc/NetworkManager/conf.d
    printf '[connection]\nwifi.powersave=2\n' > /etc/NetworkManager/conf.d/wis-tv.conf
fi
# Kleines Protokoll schont die SD-Karte
mkdir -p /etc/systemd/journald.conf.d
printf '[Journal]\nSystemMaxUse=30M\n' > /etc/systemd/journald.conf.d/wis-tv.conf

sag '5/5  Beim Einschalten starten'
systemctl daemon-reload
systemctl disable getty@tty1.service 2>/dev/null || true
systemctl set-default multi-user.target
systemctl enable wis-tv.service wis-tv-neustart.timer

sag 'Fertig. Jetzt neu starten: sudo reboot'
echo 'Danach erscheint am Fernseher ein QR-Code. Mit dem Handy scannen, anmelden, Code vergleichen und freigeben.'
