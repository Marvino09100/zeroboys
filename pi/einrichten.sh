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
DESIGN=/usr/share/plymouth/themes/wis
STARTOPTIONEN=(quiet splash plymouth.ignore-serial-consoles logo.nologo vt.global_cursor_default=0 loglevel=3 systemd.show_status=false)
sag() { printf '\n\033[1m%s\033[0m\n' "$*"; }
# Startoptionen des Pi liegen je nach Version an verschiedenen Stellen
BOOT=/boot/firmware
[ -f "$BOOT/cmdline.txt" ] || BOOT=/boot

# Schreibt die Startzeile neu. Sie muss einzeilig bleiben und den Systemdatenträger nennen, sonst startet der Pi nicht mehr.
startzeile() {
    local neu="$1"
    [[ "$neu" == *root=* && "$neu" != *$'\n'* ]] || { echo 'Startzeile unverändert gelassen.'; return; }
    [ -f "$BOOT/cmdline.txt.vor-wis" ] || cp "$BOOT/cmdline.txt" "$BOOT/cmdline.txt.vor-wis"
    printf '%s\n' "$neu" > "$BOOT/cmdline.txt.neu"
    sync
    mv "$BOOT/cmdline.txt.neu" "$BOOT/cmdline.txt"
}
abbruch() { printf '\nFehler: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || abbruch 'Bitte mit "sudo bash einrichten.sh ..." starten.'
if ! command -v apt-get >/dev/null || ! command -v systemctl >/dev/null; then abbruch "Das Skript braucht Raspberry Pi OS oder Debian."; fi

if [ "${1:-}" = '--entfernen' ]; then
    systemctl disable --now wis-tv.service wis-tv-neustart.timer 2>/dev/null || true
    rm -f /etc/systemd/system/wis-tv.service /etc/systemd/system/wis-tv-neustart.service /etc/systemd/system/wis-tv-neustart.timer \
        /usr/local/bin/wis-tv-browser /etc/wis-tv.conf /etc/pam.d/wis-tv /etc/apt/apt.conf.d/52wis-tv /etc/systemd/journald.conf.d/wis-tv.conf \
        /etc/NetworkManager/conf.d/wis-tv.conf /etc/chromium/policies/managed/wis-tv.json /etc/chromium-browser/policies/managed/wis-tv.json
    rm -f /usr/local/bin/wis-tv-vorbereiten /etc/udev/rules.d/90-wis-tv.rules
    rm -rf /usr/local/share/wis-tv
    systemctl unmask plymouth-quit.service 2>/dev/null || true
    if [ -d "$DESIGN" ]; then
        altes=$(cat /etc/wis-tv.design 2>/dev/null || true)
        rm -rf "$DESIGN" /etc/wis-tv.design
        [ -d "/usr/share/plymouth/themes/${altes:-pix}" ] && plymouth-set-default-theme -R "${altes:-pix}" || plymouth-set-default-theme -R details || true
    fi
    if [ -f "$BOOT/cmdline.txt.vor-wis" ]; then
        zeile=" $(tr -d '\r\n' < "$BOOT/cmdline.txt") "
        for o in "${STARTOPTIONEN[@]}"; do
            # nur entfernen, was vorher nicht da war
            grep -qw -- "$o" "$BOOT/cmdline.txt.vor-wis" || zeile="${zeile/ $o / }"
        done
        zeile="${zeile/ console=tty3 / console=tty1 }"
        zeile="${zeile# }"
        startzeile "${zeile% }"
        rm -f "$BOOT/cmdline.txt.vor-wis"
    fi
    if [ -f "$BOOT/config.txt" ]; then sed -i '/^# WIS: /,/^disable_splash=1$/d' "$BOOT/config.txt"; fi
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

sag '1/6  Verbindung zum Werkstattsystem prüfen'
command -v curl >/dev/null || { apt-get update -q; apt-get install -y -q curl; }
curl -fsS --max-time 20 -o /dev/null "$ADRESSE/assets/pi/auto.png" \
    || abbruch "Unter $ADRESSE antwortet kein Werkstattsystem ab Version 1.8.0. Adresse, Internet und Uhrzeit des Pi prüfen."
echo 'In Ordnung.'

sag '2/6  Programme installieren (dauert einige Minuten)'
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
verfuegbar() { [ "$(LC_ALL=C apt-cache policy "$1" 2>/dev/null | awk '/Candidate:/ {print $2}')" != '(none)' ] && [ -n "$(apt-cache policy "$1" 2>/dev/null)" ]; }
if verfuegbar chromium; then BROWSER=chromium; elif verfuegbar chromium-browser; then BROWSER=chromium-browser; else abbruch 'Der Browser Chromium ist nicht verfügbar.'; fi
PAKETE=("$BROWSER")
if verfuegbar "$BROWSER-sandbox"; then PAKETE+=("$BROWSER-sandbox"); fi # ohne das Paket startet der Browser je nach System nicht
if verfuegbar imv; then PAKETE+=(imv); fi # zeigt das Startbild weiter, bis der Browser geladen ist
apt-get install -y -q --no-install-recommends "${PAKETE[@]}" cage curl plymouth plymouth-themes libpam-systemd dbus-user-session fonts-dejavu-core fonts-noto-core unattended-upgrades ca-certificates

sag '3/6  Anzeige einrichten'
# Eigener Benutzer ohne Passwort und ohne Administratorrechte
id "$BENUTZER" >/dev/null 2>&1 || useradd --system --create-home --home-dir "$HEIM" --shell /usr/sbin/nologin "$BENUTZER"
chmod 700 "$HEIM"
for gruppe in video render input; do
    if getent group "$gruppe" >/dev/null; then usermod -aG "$gruppe" "$BENUTZER"; fi
done
printf 'WIS_ADRESSE=%s\n' "$ADRESSE" > /etc/wis-tv.conf

cat > /usr/local/bin/wis-tv-browser <<'ENDE'
#!/bin/bash
# Startet den Browser im Vollbild. Ohne Verbindung lädt er später selbst nach.
# Bis er geladen ist, bleibt das letzte Startbild stehen.
if command -v imv-wayland >/dev/null; then
    timeout 60 imv-wayland -f -s full -b 0f2028 /usr/share/plymouth/themes/wis/fertig.png >/dev/null 2>&1 &
fi
BROWSER=$(command -v chromium || command -v chromium-browser)
exec "$BROWSER" --kiosk --ozone-platform=wayland --user-data-dir="$HOME/browser" --disk-cache-size=20000000 \
    --no-first-run --no-default-browser-check --noerrdialogs --disable-session-crashed-bubble --hide-crash-restore-bubble \
    --password-store=basic --disable-features=Translate --disable-pinch --force-dark-mode --autoplay-policy=user-gesture-required \
    "$WIS_ADRESSE/?p=tv"
ENDE
cat > /usr/local/bin/wis-tv-vorbereiten <<'ENDE'
#!/bin/bash
# Läuft vor der Anzeige, solange noch das Startbild zu sehen ist: höchstens eine Minute auf das Netzwerk warten,
# dann das Auto ins Ziel fahren lassen und den Bildschirm übergeben.
while [ "$SECONDS" -lt 60 ]; do
    curl -fsS --max-time 5 -o /dev/null "$WIS_ADRESSE/assets/tv.js" 2>/dev/null && break
    sleep 1
done
if plymouth --ping 2>/dev/null; then
    plymouth update --status=wis-bereit
    sleep 2
    plymouth quit --retain-splash
fi
exit 0
ENDE
chmod 755 /usr/local/bin/wis-tv-browser /usr/local/bin/wis-tv-vorbereiten

# Kein Mauszeiger: Mäuse (auch die, als die sich der HDMI-Anschluss ausgibt) ignorieren,
# dazu ein durchsichtiger Zeiger von einem Bildpunkt
cat > /etc/udev/rules.d/90-wis-tv.rules <<'ENDE'
SUBSYSTEM=="input", ENV{ID_INPUT_MOUSE}=="1", ENV{LIBINPUT_IGNORE_DEVICE}="1"
SUBSYSTEM=="input", ENV{ID_INPUT_TOUCHPAD}=="1", ENV{LIBINPUT_IGNORE_DEVICE}="1"
SUBSYSTEM=="input", ENV{ID_INPUT_POINTINGSTICK}=="1", ENV{LIBINPUT_IGNORE_DEVICE}="1"
SUBSYSTEM=="input", ATTRS{name}=="vc4-hdmi*", ENV{LIBINPUT_IGNORE_DEVICE}="1"
ENDE
ZEIGER=/usr/local/share/wis-tv/zeiger/default/cursors
mkdir -p "$ZEIGER"
printf '[Icon Theme]\nName=Unsichtbar\n' > "$ZEIGER/../index.theme"
echo 'WGN1chAAAAAAAAEAAQAAAAIA/f8YAAAAHAAAACQAAAACAP3/GAAAAAEAAAABAAAAAQAAAAAAAAAAAAAAAAAAAAAAAAA=' | base64 -d > "$ZEIGER/left_ptr"
for name in default pointer text wait watch progress crosshair move grab grabbing hand1 hand2 xterm not-allowed top_left_arrow; do
    ln -sf left_ptr "$ZEIGER/$name"
done
ln -sfn default /usr/local/share/wis-tv/zeiger/left_ptr # unter diesem Namen sucht cage das Thema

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
After=systemd-user-sessions.service plymouth-start.service network-online.target dbus.socket systemd-logind.service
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
Environment=XDG_SESSION_TYPE=wayland XCURSOR_PATH=/usr/local/share/wis-tv/zeiger XCURSOR_THEME=default XCURSOR_SIZE=24
ExecStartPre=+/usr/local/bin/wis-tv-vorbereiten
TimeoutStartSec=120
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

sag '4/6  Startbild einrichten'
mkdir -p "$DESIGN"
for bild in logo auto ziel strich-an strich-aus fertig; do
    curl -fsS --max-time 20 -o "$DESIGN/$bild.png" "$ADRESSE/assets/pi/$bild.png"
done
printf '[Plymouth Theme]\nName=Werkstatt-Infosystem\nDescription=Logo und Auto auf der Straße\nModuleName=script\n\n[script]\nImageDir=%s\nScriptFile=%s/wis.script\n' "$DESIGN" "$DESIGN" > "$DESIGN/wis.plymouth"
cat > "$DESIGN/wis.script" <<'ENDE'
// Logo in der Mitte, darunter eine Straße. Das Auto fährt mit dem Startfortschritt bis zur Zielflagge.
Window.SetBackgroundTopColor(0.059, 0.125, 0.157);
Window.SetBackgroundBottomColor(0.059, 0.125, 0.157);
breite = Window.GetWidth();
hoehe = Window.GetHeight();
f = hoehe / 1080;
fun bild(datei, b, h) { return Image(datei).Scale(Math.Int(b * f), Math.Int(h * f)); }

logo = Sprite(bild("logo.png", 256, 256));
logo.SetPosition(Math.Int(breite / 2 - 128 * f), Math.Int(hoehe * 0.24), 1);

lang = Math.Int(breite * 0.6);
links = Math.Int(breite * 0.2);
strasse = Math.Int(hoehe * 0.72);

// Straße aus gleich langen Strichen: vor dem Auto dunkel, dahinter hell
anzahl = 24;
strich_an = bild("strich-an.png", 28, 8);
strich_aus = bild("strich-aus.png", 28, 8);
for (i = 0; i < anzahl; i++) {
    x = links + Math.Int((i + 0.25) * lang / anzahl);
    aus[i] = Sprite(strich_aus);
    aus[i].SetPosition(x, strasse, 2);
    an[i] = Sprite(strich_an);
    an[i].SetPosition(x, strasse, 3);
    an[i].SetOpacity(0);
    mitte[i] = x;
}
ziel = Sprite(bild("ziel.png", 72, 120));
ziel.SetPosition(links + lang, strasse - Math.Int(114 * f), 4);
auto = Sprite(bild("auto.png", 240, 96));

fortschritt = 0;
stand = 0;
bereit = 0;
fun weiter(dauer, anteil) { if (anteil > fortschritt) fortschritt = anteil; }
Plymouth.SetBootProgressFunction(weiter);
fun meldung(text) { if (text == "wis-bereit") bereit = 1; }
Plymouth.SetUpdateStatusFunction(meldung);

fun zeichnen() {
    // Bis alles bereit ist, höchstens 90 % der Strecke. Danach zügig ins Ziel.
    if (bereit) soll = 1; else soll = Math.Min(fortschritt, 1) * 0.9;
    if (bereit) stand = Math.Min(stand + 0.015, 1); else stand += (soll - stand) * 0.04;
    x = links + stand * (lang - 200 * f);
    auto.SetPosition(Math.Int(x), strasse - Math.Int((92 + Math.Sin(stand * 90) * 1.5) * f), 5);
    for (i = 0; i < anzahl; i++) {
        if (mitte[i] < x + 100 * f || stand == 1) an[i].SetOpacity(1); else an[i].SetOpacity(0);
    }
}
Plymouth.SetRefreshFunction(zeichnen);
ENDE
if [ ! -f /etc/wis-tv.design ]; then plymouth-set-default-theme > /etc/wis-tv.design 2>/dev/null || true; fi
plymouth-set-default-theme -R wis
# Das Startbild beendet wis-tv-vorbereiten selbst, sonst wäre dazwischen kurz die Textkonsole zu sehen
systemctl mask plymouth-quit.service
if [ -f "$BOOT/cmdline.txt" ]; then
    zeile=" $(tr -d '\r\n' < "$BOOT/cmdline.txt") "
    zeile="${zeile/ console=tty1 / console=tty3 }"
    for o in "${STARTOPTIONEN[@]}"; do
        [[ "$zeile" == *" $o "* ]] || zeile="$zeile$o "
    done
    zeile="${zeile# }"
    startzeile "${zeile% }"
fi
# Buntes Testbild ganz am Anfang abschalten
if [ -f "$BOOT/config.txt" ] && ! grep -q '^disable_splash=1' "$BOOT/config.txt"; then
    printf '\n# WIS: kein Farbbild beim Einschalten\n[all]\ndisable_splash=1\n' >> "$BOOT/config.txt"
fi

sag '5/6  Sicherheitsupdates und Netzwerk'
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

sag '6/6  Beim Einschalten starten'
systemctl daemon-reload
systemctl disable getty@tty1.service 2>/dev/null || true
systemctl set-default multi-user.target
systemctl enable wis-tv.service wis-tv-neustart.timer

sag 'Fertig. Jetzt neu starten: sudo reboot'
echo 'Danach erscheint am Fernseher ein QR-Code. Mit dem Handy scannen, anmelden, Code vergleichen und freigeben.'
