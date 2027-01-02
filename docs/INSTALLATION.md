# Installation

## 1. Server (Ubuntu mit Plesk)

Voraussetzung: PHP 8.1 oder neuer mit `pdo_sqlite`, `mbstring`, `openssl` und `zip` (für Word-Dateien). Das ist bei Plesk normalerweise vorhanden.

1. **Subdomain anlegen**, z. B. `werkstatt.ihre-domain.de`: *Websites & Domains → Subdomain hinzufügen*.
2. **SSL-Zertifikat** ausstellen: *SSL/TLS-Zertifikate → Let's Encrypt*. Ohne HTTPS startet das System nicht.
3. **Dateien hochladen:** Im Dateimanager im Hauptverzeichnis des Abonnements (neben `httpdocs`, nicht darin) den Ordner `wis` anlegen. Den Inhalt des Ordners `server` dort hineinkopieren. Danach gibt es `wis/app`, `wis/bin` und `wis/public`.
4. **Dokumentenstamm** der Subdomain auf `wis/public` setzen: *Hosting-Einstellungen → Dokumentenstamm*.
   Das ist wichtig: Nur so liegt die Datenbank außerhalb des Web-Bereichs. Liegt sie innerhalb, sperrt sich das System selbst.
5. **PHP-Version** 8.1 oder neuer wählen: *PHP-Einstellungen*.
6. **Einrichten:** Die Subdomain im Browser öffnen. Der Einrichtungscode steht in `wis/data/einrichtungscode.txt` (im Dateimanager öffnen). Danach Werkstattname und Administratorkonto festlegen und einen Passkey oder eine Authenticator-App einrichten.
7. **Mitarbeiter anlegen** unter *Verwaltung*. Jede Person sollte ein eigenes Konto mit passender Rolle haben (Mitarbeiter, Manager oder Administrator). Bei der ersten Anmeldung richtet sie selbst Passwort und zweiten Faktor ein.

8. **Rechtliche Dokumente** ausfüllen, bevor echte Kunden erfasst werden: *Verwaltung → Rechtliche Dokumente → Firmenangaben*. Danach der „Checkliste vor dem ersten Kunden“ folgen.

### Backup

- Bei der ersten Anmeldung des Tages entsteht automatisch ein Backup in `wis/data/backups`. Es bleibt 30 Tage erhalten.
- Diese Backups liegen **auf demselben Server**. Richten Sie deshalb zusätzlich in Plesk den *Backup-Manager* mit externem Speicher und Passwortschutz ein.
- Optional ein Backup auch an Tagen ohne Anmeldung: *Geplante Aufgaben → PHP-Skript ausführen*, Skript `wis/bin/backup.php`, täglich, mit derselben PHP-Version.

**Wiederherstellen:** Subdomain in Plesk deaktivieren. In `wis/data` die Dateien `werkstatt.sqlite`, `werkstatt.sqlite-wal` und `werkstatt.sqlite-shm` an einen anderen Ort verschieben. Das gewünschte Backup nach `wis/data` kopieren und in `werkstatt.sqlite` umbenennen. Subdomain wieder aktivieren.

Die Datei `wis/data/schluessel.bin` gehört nicht zu diesen Backups. Sie entschlüsselt die Geheimnisse der Authenticator-Apps. Beim Umzug auf einen anderen Server müssen Sie sie mitnehmen. Fehlt sie, funktionieren App-Codes nicht mehr, Passkeys und Notfallcodes schon. Der Plesk-*Backup-Manager* sichert sie mit.

### Update

Vorher in der *Verwaltung* ein Backup herunterladen. Dann die Ordner `app`, `bin` und `public` ersetzen. Die Datenbank passt sich beim ersten Aufruf selbst an. **Den Ordner `data` nie löschen oder überschreiben**, er enthält alle Daten.

**Von Version 1.2.1 oder älter:** Nach dem Update muss jede Person bei der nächsten Anmeldung einen zweiten Faktor einrichten, vorher sind keine Daten erreichbar. Informieren Sie Ihre Mitarbeiter und führen Sie das Update nicht mitten im Betrieb durch.

**Von Version 1.3.0 oder älter:** Die erlaubten Kontaktwege für Erinnerungen werden jetzt angekreuzt statt eingetippt. Eindeutige alte Einträge wie „E-Mail, Telefon“ gelten weiter. Alles andere gilt vorsichtshalber nicht als Einwilligung, bis Sie es im Kundenformular neu ankreuzen.

**Von Version 1.5.0 oder älter:** Vorhandene Kennzeichen werden beim Update einheitlich geschrieben, z. B. „HGW M 201“. Ohne Trennung erfasste wie „HGWM201“ sind nicht eindeutig (HGW M oder HG WM) und bleiben unverändert. Das Formular fragt beim nächsten Bearbeiten nach.

**Von Version 1.15.1 oder älter:** Erst den Server aktualisieren, vorher ein Backup machen. Dann auf jedem Raspberry Pi **ein letztes Mal** das neue `einrichten.sh` (1.16.0) ausführen und neu starten. Ab dann holen sich die Geräte neue Fassungen selbst. *Technische und organisatorische Maßnahmen* neu herunterladen.

**Von Version 1.15.0:** Am Server ist nichts zu tun. Auf dem Raspberry Pi das neue `einrichten.sh` (1.15.1) ausführen und neu starten. Mit dem Skript 1.15.0 kann der Bildschirm nach dem Startbild schwarz bleiben.

**Von Version 1.14.0 oder älter:** Erst den Server aktualisieren, vorher ein Backup machen. Dann auf dem Raspberry Pi das neue `einrichten.sh` einmal ausführen und neu starten. Die Kopplung bleibt erhalten.

**Von Version 1.13.0:** Nur den Server aktualisieren, vorher ein Backup machen. Die Tabelle für Vormerkungen entsteht beim ersten Aufruf. *Datenschutzhinweise für Kunden*, *Verzeichnis* und *Löschkonzept* neu herunterladen.

**Von Version 1.12.0:** Nur den Server aktualisieren. Vorhandene Anleitungen werden automatisch gegliedert angezeigt, ihr Text bleibt unverändert.

**Von Version 1.11.0:** Nur den Server aktualisieren. Beim ersten Aufruf gleicht das System die Schreibweise vorhandener Hersteller und Modelle an die Liste an und legt eigene Zahlen für die Statistik an. Vorher unbedingt ein Backup machen und `app` und `public` vollständig hochladen. *Verzeichnis* und *Löschkonzept* neu herunterladen.

**Von Version 1.10.0:** Nur den Server aktualisieren. *Verzeichnis* und *Datenschutzhinweise für Mitarbeiter* neu herunterladen, dort steht jetzt die Auswertung der Zu- und Absagen.

**Von Version 1.9.0:** Nur den Server aktualisieren. Am Raspberry Pi und in der Windows-App ist nichts zu tun. Das *Verzeichnis* erwähnt jetzt die Zu- und Absagen zu Terminen.

**Von Version 1.8.0:** Für Neustart und Ausschalten per Handy das neue `einrichten.sh` auf dem Raspberry Pi einmal ausführen und neu starten, nach dem Server. Die Kopplung bleibt erhalten.

**Von Version 1.7.0:** Auf dem Raspberry Pi das neue `einrichten.sh` einmal ausführen und neu starten, dann erscheint das neue Startbild und der Mauszeiger ist weg. Erst den Server aktualisieren. Die Kopplung bleibt erhalten.

**Von Version 1.6.0 oder älter:** Die Dokumente *Technische und organisatorische Maßnahmen*, *Löschkonzept* und *Verzeichnis* erwähnen jetzt Fernseher, Fotos und Checklisten. Legen Sie die neue Fassung ab.

### Zweiter Faktor (Passkey oder Authenticator-App)

- Eins von beiden ist für jedes Konto Pflicht, beides zusammen ist möglich. Verwaltet wird es im Menü unter *Anmeldung & Sicherheit*.
- **Passkeys gelten nur für die Adresse, unter der sie eingerichtet wurden.** Legen Sie die Subdomain deshalb endgültig fest. Nach einem Adresswechsel helfen App-Code oder Notfallcode, danach richtet jede Person einen neuen Passkey ein.
- Für Authenticator-Apps muss die Uhrzeit auf Server und Handy stimmen.
- **Gerät verloren:** mit Notfallcode anmelden. Ohne Codes setzt ein Administrator den zweiten Faktor zurück: *Verwaltung → Person öffnen → Passkeys und Authenticator-App → Zurücksetzen*. Vergewissern Sie sich vorher, dass wirklich die Person selbst fragt.
- Empfehlung: Zwei Personen als Administrator anlegen, damit sich niemand endgültig aussperrt.

### Administrator ausgesperrt

Per SSH als Benutzer des Abonnements, im Ordner `wis`:

```sh
/opt/plesk/php/8.3/bin/php bin/passwort.php BENUTZERNAME
```

Der Befehl gibt ein neues Startpasswort aus. Mit dem Zusatz `--faktoren` entfernt er auch Passkeys, Authenticator-App und Notfallcodes der Person. Passen Sie `8.3` an Ihre PHP-Version an. Führen Sie ihn nicht als `root` aus, sonst kann die Webanwendung die Datenbank eventuell nicht mehr beschreiben.

## 2. Windows-Anwendung

1. `Werkstatt-Infosystem-Setup-1.0.0.exe` auf jedem PC ausführen. Administratorrechte sind nicht nötig.
2. Die Anwendung ist nicht digital signiert. Windows SmartScreen kann deshalb warnen: *Weitere Informationen → Trotzdem ausführen*. Nutzen Sie nur die Datei aus Ihrer eigenen Quelle.
3. Beim ersten Start die Serveradresse eingeben, z. B. `https://werkstatt.ihre-domain.de`.

Die Anwendung speichert keine Kundendaten auf dem PC und braucht eine Verbindung zum Server.

## 3. Handy und Tablet

Eine App aus dem Store ist nicht nötig. Öffnen Sie die Serveradresse im Browser und legen Sie sie auf den Startbildschirm:

- **iPhone / iPad (Safari):** *Teilen → Zum Home-Bildschirm*
- **Android (Chrome):** *Menü (⋮) → Zum Startbildschirm hinzufügen* oder *App installieren*

Danach startet das System wie eine App. Sichern Sie Geräte mit Kundenzugriff mit einer Displaysperre. Geht ein Gerät verloren, setzen Sie unter *Verwaltung* Passkeys und Authenticator-App der Person zurück und vergeben Sie ein neues Startpasswort. Das meldet sie auf allen Geräten ab.

## 4. Fernseher in der Werkstatt

Der Fernseher zeigt Fahrzeug, Auftrag, Checkliste, Service-Resets, Tipps und Fotos in großer Schrift. Gesteuert wird mit dem Handy. Zum Ausprobieren genügt ein beliebiger PC oder der Browser des Fernsehers: `https://werkstatt.ihre-domain.de/?p=tv`.

### Raspberry Pi einrichten

Empfohlen: Raspberry Pi 4 oder 5 mit mindestens 2 GB, passendes Netzteil, geschlossenes Gehäuse, möglichst LAN-Kabel.

1. **SD-Karte beschreiben** mit dem *Raspberry Pi Imager* am PC: *Raspberry Pi OS (other) → Raspberry Pi OS Lite (64-bit)*. In den Einstellungen Benutzername, **eigenes Passwort**, WLAN und Zeitzone *Europe/Berlin* festlegen. SSH nur einschalten, wenn Sie es brauchen.
2. **Skript kopieren:** Karte noch einmal einstecken und `einrichten.sh` auf das Laufwerk `bootfs` kopieren.
3. **Pi starten** mit Fernseher und Tastatur (oder per SSH) und anmelden. Dann mit Ihrer Adresse:

   ```sh
   sudo bash /boot/firmware/einrichten.sh https://werkstatt.ihre-domain.de
   sudo reboot
   ```
4. **Koppeln:** Der Fernseher zeigt einen QR-Code. Mit dem Handy scannen, anmelden, Code vergleichen, Namen vergeben, freigeben. Das ist nur einmal nötig. Tastatur abziehen.

Der Pi startet danach immer direkt in die Anzeige. Dabei erscheinen das Logo und ein Auto, das mit dem Startfortschritt ins Ziel fährt. Beim allerersten Start kennt der Pi seine Startdauer noch nicht, danach fährt es gleichmäßiger. Mäuse werden nicht beachtet, eine Tastatur funktioniert weiter. Sicherheitsupdates installiert er nachts selbst und startet dafür gegen 4 Uhr neu, wenn er eingeschaltet ist. Adresse ändern: Skript mit neuer Adresse noch einmal ausführen. Zurücknehmen: `sudo bash /boot/firmware/einrichten.sh --entfernen`.

Nach dem Koppeln den Pi mindestens eine Minute eingeschaltet lassen, damit er sich die Kopplung merkt.

**Prüfen, ob alles eingerichtet ist:** `sudo bash /var/lib/wis-tv-update/aktuell.sh --pruefen` zeigt eine Liste und ändert nichts.

**Bild bleibt nach dem Startbild lange schwarz:** Der Browser braucht auf dem Raspberry Pi 3 etwas Zeit. Bis er bereit ist, kann der Bildschirm kurz schwarz sein. Dauert es länger als fünf Minuten: Tastatur anschließen, *Strg + Alt + F2*, anmelden und `sudo journalctl -u wis-tv -n 50` ausführen.

### Automatische Aktualisierung

Nach einem Update des Servers ist am Pi nichts mehr zu tun:

- Er sieht jede Nacht um 2:30 Uhr und kurz nach jedem Einschalten nach, ob der Server ein neues `einrichten.sh` mitbringt. War er nachts aus, spielt er es frühestens zehn Minuten nach dem Einschalten ein und nur, wenn gerade das Ruhebild zu sehen ist. Danach startet er einmal neu.
- Läuft die Anzeige danach nicht, kehrt er nach etwa 20 Minuten selbst zur vorherigen Fassung zurück. Am nächsten Tag versucht er es noch einmal, danach erst wieder mit einer neueren Fassung.
- Den Stand sehen Sie unter *Fernseher → Bildschirm → Software auf dem Gerät*.
- Nur gekoppelte Geräte bekommen die Updates. Lassen Sie den Pi beim Update möglichst am Strom. Fällt er trotzdem aus, macht das Gerät beim nächsten Einschalten weiter.
- **Wichtig:** Was auf dem Server liegt, führt der Pi mit allen Rechten aus. Wer den Server übernimmt, hat damit auch Zugriff auf diese Geräte und das Netz, in dem sie hängen. Schützen Sie den Plesk-Zugang mit starkem Passwort und zweitem Faktor.
- Erkannt wird nur, ob die Seite am Gerät läuft. Ob der Fernseher wirklich ein Bild zeigt, kann das System nicht sehen.

Das zuletzt eingespielte Skript liegt auf dem Pi. Prüfen: `sudo bash /var/lib/wis-tv-update/aktuell.sh --pruefen`. Protokoll: `sudo journalctl -u wis-tv-update`.

### Bedienen

- Bei Fahrzeug, Termin, Tipp und Service-Reset auf *Auf Fernseher zeigen* tippen. Danach öffnet sich die Fernbedienung zum Blättern, Vergrößern und Ausblenden. Später kommen Sie über den QR-Code im Ruhebild oder im Menü über *Fernseher* dorthin.
- **Checkliste:** beim Termin anlegen, auf Wunsch aus einer Vorlage, und am Handy abhaken. Erledigte Punkte werden beim Eintragen in die Historie übernommen.
- **Design anpassen** (jeder Mitarbeiter): *Fernseher* öffnen, Bildschirm wählen, *Design anpassen*. Hintergrund, Akzentfarbe, Schriftgröße, Inhalte des Ruhebilds, eigener Text und Hintergrundbild gelten nur für diesen Bildschirm.
- **Neu starten oder ausschalten** (jeder Mitarbeiter): *Fernseher* öffnen, Bildschirm wählen, unter *Gerät neu starten oder ausschalten* den Punkt antippen und bestätigen. Der Pi holt den Befehl innerhalb weniger Sekunden ab. Nach dem Ausschalten 20 Sekunden warten, erst dann vom Strom trennen. Zum Einschalten kurz vom Strom trennen und wieder anschließen. In der ersten Minute nach dem Koppeln sind die Knöpfe gesperrt.
- **Bildschirm löschen** (nur Administratoren): *Fernseher* öffnen, Bildschirm wählen, *Bildschirm löschen*.
- **Verwaltung → Fernseher:** Name, Zeit bis zum Ruhebild, Tagesplan ein- oder ausblenden, Gerät löschen. Bei Diebstahl oder Weitergabe des Pi sofort löschen, damit ist der Zugang gesperrt.

### Datenschutz

Kundenname, Kontaktdaten, FIN, Notizen und Beschreibungen werden nie an den Fernseher übertragen. Kennzeichen, Titel von Terminen und Arbeiten sowie Checklisten schon. Schreiben Sie dort keine Namen hinein und stellen Sie den Fernseher möglichst so auf, dass Kunden ihn nicht einsehen.

## Datensicherheit

Eingebaut:

- Zugriff nur mit Konto über HTTPS. Passwörter werden nur als Hash gespeichert.
- Zweiter Faktor für alle Konten Pflicht: Passkey oder Authenticator-App, dazu einmalige Notfallcodes.
- Sperre nach 5 Fehlversuchen für 15 Minuten. Automatische Abmeldung nach 2 Stunden ohne Aktivität.
- Drei Rollen: Mitarbeiter legen an und bearbeiten. Manager dürfen zusätzlich löschen, Datenauskunft und Löschprüfung nutzen. Konten, Backup, Protokoll und Firmenangaben sind Administratoren vorbehalten.
- Protokoll über Anmeldungen und Änderungen.
- Schutz gegen SQL-Injection, eingeschleusten Code (XSS, CSP) und gefälschte Anfragen (CSRF).
- Gleichzeitige Änderungen überschreiben sich nicht gegenseitig.
- DSGVO: Datenauskunft je Kunde als Datei und vollständiges Löschen. In Backups verschwinden gelöschte Daten nach spätestens 30 Tagen, in eigenen und Plesk-Backups nach deren Aufbewahrungsfrist.

Darum kümmern Sie sich:

- Plesk, Ubuntu und PHP aktuell halten.
- Die Datenbankdatei ist nicht verschlüsselt. Wer Vollzugriff auf den Server hat, kann sie lesen.
- Auftragsverarbeitungsvertrag mit dem Hoster schließen und die Unterlagen unter *Rechtliche Dokumente* ausfüllen, prüfen lassen und anwenden.
