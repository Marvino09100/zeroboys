# Installation

## 1. Server (Ubuntu mit Plesk)

Voraussetzung: PHP 8.1 oder neuer mit `pdo_sqlite`, `mbstring` und `zip` (für Word-Dateien). Das ist bei Plesk normalerweise vorhanden.

1. **Subdomain anlegen**, z. B. `werkstatt.ihre-domain.de`: *Websites & Domains → Subdomain hinzufügen*.
2. **SSL-Zertifikat** ausstellen: *SSL/TLS-Zertifikate → Let's Encrypt*. Ohne HTTPS startet das System nicht.
3. **Dateien hochladen:** Im Dateimanager im Hauptverzeichnis des Abonnements (neben `httpdocs`, nicht darin) den Ordner `wis` anlegen. Den Inhalt des Ordners `server` dort hineinkopieren. Danach gibt es `wis/app`, `wis/bin` und `wis/public`.
4. **Dokumentenstamm** der Subdomain auf `wis/public` setzen: *Hosting-Einstellungen → Dokumentenstamm*.
   Das ist wichtig: Nur so liegt die Datenbank außerhalb des Web-Bereichs. Liegt sie innerhalb, sperrt sich das System selbst.
5. **PHP-Version** 8.1 oder neuer wählen: *PHP-Einstellungen*.
6. **Einrichten:** Die Subdomain im Browser öffnen. Der Einrichtungscode steht in `wis/data/einrichtungscode.txt` (im Dateimanager öffnen). Danach Werkstattname und Administratorkonto festlegen.
7. **Mitarbeiter anlegen** unter *Verwaltung*. Jede Person sollte ein eigenes Konto haben.

8. **Rechtliche Dokumente** ausfüllen, bevor echte Kunden erfasst werden: *Verwaltung → Rechtliche Dokumente → Firmenangaben*. Danach der „Checkliste vor dem ersten Kunden“ folgen.

### Backup

- Bei der ersten Anmeldung des Tages entsteht automatisch ein Backup in `wis/data/backups`. Es bleibt 30 Tage erhalten.
- Diese Backups liegen **auf demselben Server**. Richten Sie deshalb zusätzlich in Plesk den *Backup-Manager* mit externem Speicher und Passwortschutz ein.
- Optional ein Backup auch an Tagen ohne Anmeldung: *Geplante Aufgaben → PHP-Skript ausführen*, Skript `wis/bin/backup.php`, täglich, mit derselben PHP-Version.

**Wiederherstellen:** Subdomain in Plesk deaktivieren. In `wis/data` die Dateien `werkstatt.sqlite`, `werkstatt.sqlite-wal` und `werkstatt.sqlite-shm` an einen anderen Ort verschieben. Das gewünschte Backup nach `wis/data` kopieren und in `werkstatt.sqlite` umbenennen. Subdomain wieder aktivieren.

### Update

Vorher in der *Verwaltung* ein Backup herunterladen. Dann die Ordner `app`, `bin` und `public` ersetzen. Die Datenbank passt sich beim ersten Aufruf selbst an. **Den Ordner `data` nie löschen oder überschreiben**, er enthält alle Daten.

### Administratorpasswort vergessen

Per SSH als Benutzer des Abonnements, im Ordner `wis`:

```sh
/opt/plesk/php/8.3/bin/php bin/passwort.php BENUTZERNAME
```

Der Befehl gibt ein neues Startpasswort aus. Passen Sie `8.3` an Ihre PHP-Version an. Führen Sie ihn nicht als `root` aus, sonst kann die Webanwendung die Datenbank eventuell nicht mehr beschreiben.

## 2. Windows-Anwendung

1. `Werkstatt-Infosystem-Setup-1.0.0.exe` auf jedem PC ausführen. Administratorrechte sind nicht nötig.
2. Die Anwendung ist nicht digital signiert. Windows SmartScreen kann deshalb warnen: *Weitere Informationen → Trotzdem ausführen*. Nutzen Sie nur die Datei aus Ihrer eigenen Quelle.
3. Beim ersten Start die Serveradresse eingeben, z. B. `https://werkstatt.ihre-domain.de`.

Die Anwendung speichert keine Kundendaten auf dem PC und braucht eine Verbindung zum Server.

## 3. Handy und Tablet

Eine App aus dem Store ist nicht nötig. Öffnen Sie die Serveradresse im Browser und legen Sie sie auf den Startbildschirm:

- **iPhone / iPad (Safari):** *Teilen → Zum Home-Bildschirm*
- **Android (Chrome):** *Menü (⋮) → Zum Startbildschirm hinzufügen* oder *App installieren*

Danach startet das System wie eine App. Sichern Sie Geräte mit Kundenzugriff mit einer Displaysperre. Geht ein Gerät verloren, setzen Sie unter *Verwaltung* ein neues Startpasswort für die Person. Das meldet sie auf allen Geräten ab.

## Datensicherheit

Eingebaut:

- Zugriff nur mit Konto über HTTPS. Passwörter werden nur als Hash gespeichert.
- Sperre nach 5 Fehlversuchen für 15 Minuten. Automatische Abmeldung nach 2 Stunden ohne Aktivität.
- Mitarbeiter dürfen anlegen und bearbeiten. Löschen, Datenauskunft und Backup sind Administratoren vorbehalten.
- Protokoll über Anmeldungen und Änderungen.
- Schutz gegen SQL-Injection, eingeschleusten Code (XSS, CSP) und gefälschte Anfragen (CSRF).
- Gleichzeitige Änderungen überschreiben sich nicht gegenseitig.
- DSGVO: Datenauskunft je Kunde als Datei und vollständiges Löschen. In Backups verschwinden gelöschte Daten nach spätestens 30 Tagen, in eigenen und Plesk-Backups nach deren Aufbewahrungsfrist.

Darum kümmern Sie sich:

- Plesk, Ubuntu und PHP aktuell halten.
- Die Datenbankdatei ist nicht verschlüsselt. Wer Vollzugriff auf den Server hat, kann sie lesen.
- Auftragsverarbeitungsvertrag mit dem Hoster schließen und die Unterlagen unter *Rechtliche Dokumente* ausfüllen, prüfen lassen und anwenden.
