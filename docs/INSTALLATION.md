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
