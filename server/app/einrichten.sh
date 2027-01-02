#!/bin/bash
# Macht aus einem Raspberry Pi eine Anzeige für das Werkstatt-Infosystem.
#
#   sudo bash einrichten.sh https://werkstatt.ihre-domain.de    einrichten oder Adresse ändern
#   sudo bash einrichten.sh --pruefen                           nur prüfen, ändert nichts
#   sudo bash einrichten.sh --entfernen                         alles zurücknehmen
#   --automatik                                                 nur für wis-tv-update: Adresse und Schlüssel bleiben
#
# Gedacht für Raspberry Pi OS auf Basis von Debian 12 und 13, am besten die Lite-Version.
# Der Pi startet danach ohne Desktop direkt in die Anzeige, installiert Sicherheitsupdates selbst
# und speichert keine Kundendaten. Neue Fassungen dieses Skripts holt er sich vom eigenen Server (wis-tv-update).
# Abbruch mit Code 75 heißt: Es fehlte Netzwerk oder ein Programm, am Gerät wurde nichts geändert. Das Skript darf mehrfach ausgeführt werden.
set -euo pipefail
umask 022
VERSION=1.16.0

BENUTZER=wis-tv
HEIM=/var/lib/wis-tv
STAND=/var/lib/wis-tv-update
AUTOMATIK=0
FEHLERCODE=1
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
    [ "$neu" != "$(cat "$BOOT/cmdline.txt")" ] || return 0 # unnötiges Schreiben auf die Startpartition vermeiden
    [ -f "$BOOT/cmdline.txt.vor-wis" ] || cp "$BOOT/cmdline.txt" "$BOOT/cmdline.txt.vor-wis"
    printf '%s\n' "$neu" > "$BOOT/cmdline.txt.neu"
    sync
    mv "$BOOT/cmdline.txt.neu" "$BOOT/cmdline.txt"
}
abbruch() { trap - ERR; printf '\n\033[1;31mABGEBROCHEN: %s\033[0m\n' "$*" >&2; exit "$FEHLERCODE"; }

# Stellt das Startbild ein und baut es in die Startdateien ALLER Systemkerne ein.
# Raspberry Pi OS bringt mehrere mit, je nach Modell startet ein anderer.
startbild() {
    plymouth-set-default-theme "$1"
    update-initramfs -u -k all
}

# Zeigt, ob alles so eingerichtet ist wie vorgesehen
pruefen() {
    local fehler=0 datei mit=0 ohne=''
    ok() { printf '  [ok]     %s\n' "$1"; }
    falsch() { printf '  \033[1;31m[FEHLT]\033[0m  %s\n' "$1"; fehler=1; }
    sag "Prüfung (Skript $VERSION)"
    printf '  Gerät:   %s\n  Kern:    %s\n' "$( { tr -d "\0" < /proc/device-tree/model; } 2>/dev/null || echo unbekannt)" "$(uname -r)"
    if [ "$(cat /etc/wis-tv.version 2>/dev/null)" = "$VERSION" ]; then ok 'Einrichtung vollständig durchgelaufen'; else falsch 'Einrichtung mit diesem Skript noch nicht vollständig durchgelaufen'; fi
    if [ "$(plymouth-set-default-theme 2>/dev/null)" = wis ]; then ok 'Startbild ausgewählt'; else falsch 'Startbild ausgewählt'; fi
    for datei in "$BOOT"/initramfs* /boot/initrd.img-*; do
        [ -f "$datei" ] || continue
        # erst vollständig einlesen, sonst bricht grep -q die Ausgabe ab und pipefail meldet einen Fehler
        if [[ "$(lsinitramfs "$datei" 2>/dev/null)" == *themes/wis/wis.script* ]]; then mit=1; else ohne="$ohne $datei"; fi
    done
    if [ -n "$ohne" ]; then falsch "Startbild in:$ohne"; elif [ "$mit" = 1 ]; then ok 'Startbild in allen Startdateien'; else ok 'Startbild wird ohne Startdatei geladen'; fi
    if [ ! -f "$BOOT/cmdline.txt" ]; then falsch 'Startzeile (cmdline.txt) gefunden'
    elif grep -qw splash "$BOOT/cmdline.txt" && ! grep -qw console=tty1 "$BOOT/cmdline.txt"; then ok 'Startzeile ohne Textausgabe'; else falsch 'Startzeile ohne Textausgabe'; fi
    if [ -f /etc/udev/rules.d/90-wis-tv.rules ] && [ -f /usr/local/share/wis-tv/zeiger/left_ptr/cursors/left_ptr ] && grep -q XCURSOR_PATH /etc/systemd/system/wis-tv.service; then ok 'Mauszeiger ausgeblendet'; else falsch 'Mauszeiger ausgeblendet'; fi
    if systemctl is-enabled -q wis-tv.service 2>/dev/null; then ok 'Anzeige startet beim Einschalten'; else falsch 'Anzeige startet beim Einschalten'; fi
    if systemctl is-enabled -q wis-tv-steuerung.service 2>/dev/null; then ok 'Neustart und Ausschalten über das Handy'; else falsch 'Neustart und Ausschalten über das Handy'; fi
    if systemctl is-enabled -q wis-tv-update.timer 2>/dev/null && [ -f "$STAND/aktuell.sh" ]; then ok 'Aktualisiert sich selbst'; else falsch 'Aktualisiert sich selbst'; fi
    if [[ "$(systemctl get-default 2>/dev/null)" == multi-user.target ]]; then ok 'Desktop startet nicht mit'; else falsch 'Desktop startet nicht mit'; fi
    journalctl -u wis-tv.service -b -o cat --no-pager 2>/dev/null | grep 'Sekunden nach dem Einschalten' | head -n 2 | sed 's/^/  Start:   /' || true
    return "$fehler"
}

[ "$(id -u)" -eq 0 ] || abbruch 'Bitte mit "sudo bash einrichten.sh ..." starten.'
if ! command -v apt-get >/dev/null || ! command -v systemctl >/dev/null; then abbruch "Das Skript braucht Raspberry Pi OS oder Debian."; fi

if [ "${1:-}" = '--pruefen' ]; then
    pruefen || abbruch 'Es fehlt noch etwas, siehe oben.'
    exit 0
fi

if [ "${1:-}" = '--entfernen' ]; then
    systemctl disable --now wis-tv.service wis-tv-neustart.timer wis-tv-steuerung.service wis-tv-update.timer 2>/dev/null || true
    systemctl stop wis-tv-update.service 2>/dev/null || true
    rm -f /etc/systemd/system/wis-tv.service /etc/systemd/system/wis-tv-neustart.service /etc/systemd/system/wis-tv-neustart.timer \
        /usr/local/bin/wis-tv-browser /etc/wis-tv.conf /etc/pam.d/wis-tv /etc/apt/apt.conf.d/52wis-tv /etc/systemd/journald.conf.d/wis-tv.conf \
        /etc/NetworkManager/conf.d/wis-tv.conf /etc/chromium/policies/managed/wis-tv.json /etc/chromium-browser/policies/managed/wis-tv.json
    rm -f /etc/systemd/system/wis-tv-steuerung.service /usr/local/bin/wis-tv-steuerung /etc/wis-tv.schluessel
    rm -f /etc/systemd/system/wis-tv-update.service /etc/systemd/system/wis-tv-update.timer /usr/local/bin/wis-tv-update /etc/wis-tv.startbild
    rm -rf "$STAND"
    rm -f /etc/wis-tv.version /usr/local/bin/wis-tv-vorbereiten /etc/udev/rules.d/90-wis-tv.rules
    rm -rf /usr/local/share/wis-tv
    systemctl unmask plymouth-quit.service 2>/dev/null || true
    if [ -d "$DESIGN" ]; then
        altes=$(cat /etc/wis-tv.design 2>/dev/null || true)
        rm -rf "$DESIGN" /etc/wis-tv.design
        apt-mark unhold rpd-plym-splash >/dev/null 2>&1 || true
        if [ -d "/usr/share/plymouth/themes/${altes:-pix}" ]; then startbild "${altes:-pix}" || true; else startbild details || true; fi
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
if [ "$ADRESSE" = '--automatik' ]; then
    AUTOMATIK=1
    ADRESSE=$(sed -n 's/^WIS_ADRESSE=//p' /etc/wis-tv.conf)
fi
ADRESSE="${ADRESSE%%\?*}"
ADRESSE="${ADRESSE%/}"
[[ "$ADRESSE" =~ ^https://[A-Za-z0-9.-]+(:[0-9]{1,5})?$ ]] || abbruch 'Bitte die Adresse angeben, z. B.: sudo bash einrichten.sh https://werkstatt.ihre-domain.de'

trap 'abbruch "Unerwarteter Fehler in Zeile $LINENO. Bitte die letzten Zeilen darüber fotografieren."' ERR
sag "Einrichtung Version $VERSION"
[ -f "$0" ] || abbruch 'Bitte das Skript als Datei ausführen: sudo bash einrichten.sh ...'
FEHLERCODE=75
[ "$AUTOMATIK" = 1 ] || systemctl stop wis-tv-update.service 2>/dev/null || true
sag '1/6  Verbindung zum Werkstattsystem prüfen'
command -v curl >/dev/null || { apt-get update -q; apt-get install -y -q curl; }
[ "$(curl -fsS --max-time 20 --max-filesize 1000000 "$ADRESSE/?p=tv&befehl=1" | head -c 20 || true)" = unbekannt ] \
    || abbruch "Unter $ADRESSE antwortet kein Werkstattsystem ab Version 1.9.0. Es wurde nichts geändert. Zuerst den Server aktualisieren, dann Adresse, Internet und Uhrzeit des Pi prüfen."
# Bilder gleich mitladen, damit später nichts mehr vom Netzwerk abhängt
BILDER=$(mktemp -d)
trap 'rm -rf "$BILDER"' EXIT
for bild in logo auto ziel strich-an strich-aus fertig; do
    curl -fsS --max-time 20 -o "$BILDER/$bild.png" "$ADRESSE/assets/pi/$bild.png"
done
echo 'In Ordnung.'

sag '2/6  Programme installieren (dauert einige Minuten)'
export DEBIAN_FRONTEND=noninteractive
APT=(apt-get -q -o DPkg::Lock::Timeout=600) # wartet, falls gerade Sicherheitsupdates laufen
[ "$AUTOMATIK" = 1 ] || "${APT[@]}" update
verfuegbar() { [ "$(LC_ALL=C apt-cache policy "$1" 2>/dev/null | awk '/Candidate:/ {print $2}')" != '(none)' ] && [ -n "$(apt-cache policy "$1" 2>/dev/null)" ]; }
if verfuegbar chromium; then BROWSER=chromium; elif verfuegbar chromium-browser; then BROWSER=chromium-browser; else abbruch 'Der Browser Chromium ist nicht verfügbar.'; fi
PAKETE=("$BROWSER")
if verfuegbar "$BROWSER-sandbox"; then PAKETE+=("$BROWSER-sandbox"); fi # ohne das Paket startet der Browser je nach System nicht
if verfuegbar imv; then PAKETE+=(imv); fi # zeigt das Startbild weiter, bis der Browser geladen ist
PAKETE+=(cage curl plymouth plymouth-themes libpam-systemd dbus-user-session fonts-dejavu-core fonts-noto-core unattended-upgrades ca-certificates)
FEHLEN=()
for paket in "${PAKETE[@]}"; do
    [[ "$(dpkg-query -W -f '${Status}' "$paket" 2>/dev/null)" == 'install ok installed' ]] || FEHLEN+=("$paket")
done
if [ "$AUTOMATIK" = 0 ]; then
    "${APT[@]}" install -y --no-install-recommends "${PAKETE[@]}"
elif [ "${#FEHLEN[@]}" -gt 0 ]; then
    "${APT[@]}" update
    "${APT[@]}" install -y --no-install-recommends "${FEHLEN[@]}"
fi

sag '3/6  Anzeige einrichten'
FEHLERCODE=1
rm -f /etc/wis-tv.version # erst ganz am Ende wieder da: so ist ein Abbruch mittendrin erkennbar
# Eigener Benutzer ohne Passwort und ohne Administratorrechte
id "$BENUTZER" >/dev/null 2>&1 || useradd --system --create-home --home-dir "$HEIM" --shell /usr/sbin/nologin "$BENUTZER"
chmod 700 "$HEIM"
for gruppe in video render input; do
    if getent group "$gruppe" >/dev/null; then usermod -aG "$gruppe" "$BENUTZER"; fi
done
# Eigener Schlüssel für Neustart und Ausschalten. Der Browser kennt nur die Prüfsumme und kann damit nichts auslösen.
if ! grep -qE '^X-Wis-Geraet: [0-9a-f]{64}$' /etc/wis-tv.schluessel 2>/dev/null; then
    (umask 077; printf 'X-Wis-Geraet: %s\n' "$(od -An -N32 -tx1 /dev/urandom | tr -d ' \n')" > /etc/wis-tv.schluessel)
fi
chmod 600 /etc/wis-tv.schluessel
printf 'WIS_ADRESSE=%s\nWIS_GERAET=%s\n' "$ADRESSE" "$(cut -d' ' -f2 /etc/wis-tv.schluessel | tr -d '\n' | sha256sum | cut -d' ' -f1)" > /etc/wis-tv.conf

cat > /usr/local/bin/wis-tv-steuerung <<'ENDE'
#!/bin/bash
# Fragt den Server nach einem Befehl. Es gibt nur zwei: neu starten und ausschalten. Alles andere wird ignoriert.
while true; do
    pause=5
    case "$(curl -fsS --max-time 10 --max-filesize 1000 -H @/etc/wis-tv.schluessel "$WIS_ADRESSE/?p=tv&befehl=1" 2>/dev/null)" in
        neustart) sleep 2; systemctl reboot; pause=60 ;;
        ausschalten) sleep 2; systemctl poweroff; pause=60 ;;
        nichts) ;;
        *) pause=15 ;;
    esac
    sleep "$pause"
done
ENDE
chmod 755 /usr/local/bin/wis-tv-steuerung
cat > /etc/systemd/system/wis-tv-steuerung.service <<'ENDE'
[Unit]
Description=Neustart und Ausschalten über das Werkstatt-Infosystem
Wants=network-online.target
After=network-online.target

[Service]
EnvironmentFile=/etc/wis-tv.conf
ExecStart=/usr/local/bin/wis-tv-steuerung
Restart=always
RestartSec=10
NoNewPrivileges=yes
CapabilityBoundingSet=
ProtectSystem=strict
ProtectHome=yes
PrivateTmp=yes
PrivateDevices=yes
ProtectKernelTunables=yes
ProtectKernelModules=yes
ProtectControlGroups=yes
RestrictAddressFamilies=AF_UNIX AF_INET AF_INET6 AF_NETLINK
MemoryMax=64M

[Install]
WantedBy=multi-user.target
ENDE

cat > /usr/local/bin/wis-tv-browser <<'ENDE'
#!/bin/bash
# Startet den Browser im Vollbild. Ohne Verbindung lädt er später selbst nach.
# Bis er geladen ist, bleibt das letzte Startbild stehen.
if command -v imv-wayland >/dev/null; then
    timeout 60 imv-wayland -f -s full -b 0f2028 /usr/share/plymouth/themes/wis/fertig.png >/dev/null 2>&1 &
fi
# Der Pi 3 hat wenig Speicher und eine langsame SD-Karte. Teile des Browsers geben sonst nach 15 Sekunden auf, und das
# Fenster bleibt leer. Raspberry Pi OS verlängert die Frist selbst nur bei Geräten bis 512 MB.
echo "Browser startet $(cut -d. -f1 /proc/uptime) Sekunden nach dem Einschalten"
BROWSER=$(command -v chromium || command -v chromium-browser)
exec "$BROWSER" --ipc-connection-timeout=120 --kiosk --ozone-platform=wayland --user-data-dir="$HOME/browser" --disk-cache-size=20000000 \
    --no-first-run --no-default-browser-check --noerrdialogs --disable-session-crashed-bubble --hide-crash-restore-bubble \
    --password-store=basic --disable-features=Translate --disable-pinch --force-dark-mode --autoplay-policy=user-gesture-required \
    "$WIS_ADRESSE/?p=tv&geraet=$WIS_GERAET"
ENDE
cat > /usr/local/bin/wis-tv-vorbereiten <<'ENDE'
#!/bin/bash
# Läuft vor der Anzeige, solange noch das Startbild zu sehen ist: höchstens eine Minute auf das Netzwerk warten,
# dann das Auto ins Ziel fahren lassen und den Bildschirm übergeben.
while [ "$SECONDS" -lt 60 ]; do
    curl -fsS --max-time 5 -o /dev/null "$WIS_ADRESSE/assets/tv.js" 2>/dev/null && break
    sleep 1
done
echo "Netzwerk bereit oder Wartezeit vorbei: $(cut -d. -f1 /proc/uptime) Sekunden nach dem Einschalten"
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

# Der Dienst für neue Fassungen dieses Skripts. Erst daneben schreiben, denn er läuft vielleicht gerade.
cat > /usr/local/bin/wis-tv-update.neu <<'ENDE'
#!/bin/bash
# Holt eine neue Fassung von einrichten.sh vom eigenen Server, spielt sie ein und startet neu. Meldet sich die Anzeige
# danach nicht, kommt die vorherige Fassung zurück. Der Stand steht auf der Karte, damit es auch nach einem Stromausfall
# richtig weitergeht: neu = wird eingespielt, probe = wird beobachtet, zurueck = vorherige Fassung wird eingespielt.
ORDNER=/var/lib/wis-tv-update

summe() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }
version() { sed -n 's/^VERSION=//p' "$1" 2>/dev/null | head -n 1; }
merke() { printf '%s\n' "$1" > "$ORDNER/lage.neu"; sync; mv "$ORDNER/lage.neu" "$ORDNER/lage"; sync; }
neustart() { sync; systemctl reboot; exit 0; }

# Fragt den Server: Prüfsumme seiner Fassung, ob der Bildschirm frei ist, Sekunden seit der letzten Meldung der Anzeige
frage() {
    local datei="$ORDNER/aktuell.sh" meldung=ok antwort
    if [ "$LAGE" = probe ]; then datei="$ORDNER/neu.sh"; meldung=probe; elif [ -f "$ORDNER/fehler" ]; then meldung=fehler; fi
    antwort=$(curl -fsS --max-time 20 --max-filesize 1000 -H @/etc/wis-tv.schluessel \
        "$WIS_ADRESSE/?p=tv&update=stand&version=$(version "$datei")&summe=$(summe "$datei")&meldung=$meldung" 2>/dev/null) || return 1
    [[ "$antwort" =~ ^([0-9a-f]{64})\ (frei|belegt)\ ([0-9]{1,12})$ ]] || return 1
    SOLL=${BASH_REMATCH[1]} BILD=${BASH_REMATCH[2]} ALTER=${BASH_REMATCH[3]}
}

einspielen() {
    local code=0
    echo "Version $(version "$ORDNER/neu.sh") wird eingespielt"
    bash "$ORDNER/neu.sh" --automatik || code=$?
    if [ "$code" = 75 ]; then
        echo 'Zurzeit nicht möglich, neuer Versuch später'
        # Nur wenn wirklich noch nichts geändert ist, gilt weiter die alte Fassung
        if [ -f /etc/wis-tv.version ]; then merke ok; fi
        exit 0
    fi
    if [ "$code" = 0 ] && [ "$(cat /etc/wis-tv.version 2>/dev/null)" = "$(version "$ORDNER/neu.sh")" ]; then
        merke probe
        neustart
    fi
    zurueck
}

zurueck() {
    local code=0 summe anzahl rest
    echo "Version $(version "$ORDNER/neu.sh") funktioniert nicht, zurück zu $(version "$ORDNER/aktuell.sh")"
    if [ "$LAGE" != zurueck ]; then
        read -r summe anzahl rest < "$ORDNER/fehler" 2>/dev/null
        if [ "$summe" = "$(summe "$ORDNER/neu.sh")" ]; then anzahl=$((anzahl + 1)); else anzahl=1; fi
        printf '%s %s %s\n' "$(summe "$ORDNER/neu.sh")" "$anzahl" "$(date +%F)" > "$ORDNER/fehler"
        merke zurueck
    fi
    bash "$ORDNER/aktuell.sh" --automatik || code=$?
    [ "$code" != 75 ] || exit 0 # ohne Netzwerk beim nächsten Mal weiter
    merke ok
    neustart
}

# Nach dem Neustart: Die Seite muss drei Minuten hintereinander laufen. Gelingt das in 15 Minuten nicht, zurück.
# Ohne Verbindung zum Server lässt sich nichts beurteilen, das zählt deshalb nicht.
beobachten() {
    local gut=0 gefragt=0
    while [ "$gut" -lt 3 ]; do
        if frage; then
            gefragt=$((gefragt + 1))
            if [ "$ALTER" -lt 40 ]; then gut=$((gut + 1)); else gut=0; fi
            [ "$gefragt" -lt 15 ] || [ "$gut" -gt 0 ] || zurueck
        fi
        sleep 60
    done
    mv "$ORDNER/neu.sh" "$ORDNER/aktuell.sh"
    rm -f "$ORDNER/fehler"
    LAGE=ok
    merke ok
    echo "Version $(version "$ORDNER/aktuell.sh") läuft"
    frage
}

# Jede fehlerhafte Fassung bekommt zwei Versuche an verschiedenen Tagen
gesperrt() {
    local summe anzahl tag
    read -r summe anzahl tag < "$ORDNER/fehler" 2>/dev/null
    [ "$summe" = "$SOLL" ] && { [ "$anzahl" -ge 2 ] || [ "$tag" = "$(date +%F)" ]; }
}

haupt() {
    local ohne=0
    [ -f "$ORDNER/aktuell.sh" ] || exit 0
    LAGE=$(cat "$ORDNER/lage" 2>/dev/null)
    case "$LAGE" in
        neu) until frage; do sleep 60; done; einspielen ;;
        zurueck) zurueck ;;
        probe) beobachten ;;
    esac
    while true; do
        if frage; then
            [ "$SOLL" != "$(summe "$ORDNER/aktuell.sh")" ] || exit 0
            if gesperrt; then exit 0; fi
            # Nicht gleich nach dem Einschalten und nicht, während jemand mit der Anzeige arbeitet
            if [ "$BILD" = frei ] && [ "$(cut -d. -f1 /proc/uptime)" -ge 600 ]; then break; fi
        else
            ohne=$((ohne + 1))
            [ "$ohne" -lt 6 ] || exit 0
        fi
        sleep 120
    done
    curl -fsS --max-time 60 --max-filesize 1000000 -H @/etc/wis-tv.schluessel -o "$ORDNER/neu.sh" "$WIS_ADRESSE/?p=tv&update=skript" || exit 0
    # Nur eine vollständige Datei einspielen, z. B. nicht mitten im Hochladen auf den Server
    if [ "$(summe "$ORDNER/neu.sh")" != "$SOLL" ] || [ "$(tail -n 1 "$ORDNER/neu.sh")" != '# Ende des Skripts' ] || ! bash -n "$ORDNER/neu.sh"; then
        echo 'Die neue Fassung ist unvollständig und wird nicht eingespielt'
        exit 0
    fi
    LAGE=neu
    merke neu
    einspielen
}
haupt
exit
ENDE
chmod 755 /usr/local/bin/wis-tv-update.neu
mv /usr/local/bin/wis-tv-update.neu /usr/local/bin/wis-tv-update
cat > /etc/systemd/system/wis-tv-update.service <<'ENDE'
[Unit]
Description=Werkstatt-Infosystem: neue Fassung der Anzeige holen
Wants=network-online.target
After=network-online.target

[Service]
Type=oneshot
EnvironmentFile=/etc/wis-tv.conf
ExecStart=/usr/local/bin/wis-tv-update
TimeoutStartSec=infinity
Nice=10
IOSchedulingClass=idle
ENDE
# Nachts, und nach dem Einschalten für Geräte, die nachts aus sind
cat > /etc/systemd/system/wis-tv-update.timer <<'ENDE'
[Unit]
Description=Werkstatt-Infosystem: nach einer neuen Fassung der Anzeige sehen

[Timer]
OnBootSec=3min
OnCalendar=*-*-* 02:30:00

[Install]
WantedBy=timers.target
ENDE

sag '4/6  Startbild einrichten'
mkdir -p "$DESIGN"
cp "$BILDER"/*.png "$DESIGN/"
chmod 644 "$DESIGN"/*.png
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
if (Plymouth.GetMode() == "boot") {
    Plymouth.SetRefreshFunction(zeichnen);
} else {
    // Beim Ausschalten und Neustarten nur das Logo
    auto.SetOpacity(0);
    ziel.SetOpacity(0);
    for (i = 0; i < anzahl; i++) aus[i].SetOpacity(0);
}
ENDE
if [ ! -f /etc/wis-tv.design ]; then plymouth-set-default-theme > /etc/wis-tv.design 2>/dev/null || true; fi
# Startdateien nur neu bauen, wenn sich das Startbild geändert hat. Das dauert lange, und ohne Strom mittendrin startet der Pi nicht mehr.
SUMME=$(cat "$DESIGN"/*.png "$DESIGN/wis.plymouth" "$DESIGN/wis.script" | sha256sum | cut -d' ' -f1)
if [ "$AUTOMATIK" = 0 ] || [ "$(cat /etc/wis-tv.startbild 2>/dev/null)" != "$SUMME" ] || [ "$(plymouth-set-default-theme)" != wis ]; then
    rm -f /etc/wis-tv.startbild
    startbild wis
    printf '%s\n' "$SUMME" > /etc/wis-tv.startbild
fi
# Das Raspberry-Paket stellt bei jeder Aktualisierung wieder sein eigenes Bild ein, deshalb diese Fassung behalten
if dpkg -s rpd-plym-splash >/dev/null 2>&1; then apt-mark hold rpd-plym-splash; fi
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
systemctl enable wis-tv.service wis-tv-neustart.timer wis-tv-steuerung.service wis-tv-update.timer

# Dieses Skript aufheben: Zu dieser Fassung kehrt der Pi zurück, wenn eine neue nicht funktioniert
if [ "$AUTOMATIK" = 0 ]; then
    mkdir -p "$STAND"
    chmod 700 "$STAND"
    [ "$0" -ef "$STAND/aktuell.sh" ] || { cp "$0" "$STAND/aktuell.neu"; mv "$STAND/aktuell.neu" "$STAND/aktuell.sh"; }
    rm -f "$STAND/lage" "$STAND/fehler" "$STAND/neu.sh"
fi
sync
printf '%s\n' "$VERSION" > /etc/wis-tv.version
pruefen || abbruch 'Es fehlt noch etwas, siehe oben. Bitte diese Liste fotografieren.'

sag 'Fertig. Jetzt neu starten: sudo reboot'
echo 'Danach erscheint am Fernseher ein QR-Code. Mit dem Handy scannen, anmelden, Code vergleichen und freigeben.'
# Ende des Skripts
