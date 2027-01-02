# Werkstatt-Infosystem

Webanwendung für Kfz-Werkstätten mit Windows-Desktopanwendung. Beide arbeiten mit denselben Daten auf Ihrem Server.

| Bereich | Inhalt |
| --- | --- |
| Kunden | Kundenerfassung, Fahrzeuge („Neues Auto“), Service- und Reparaturhistorie. Suche nach Name, Hersteller, Kennzeichen, FIN, Telefon |
| Termine | Tages-, Wochen- und Monatsansicht, Termine direkt aus Kunde oder Fahrzeug, erledigte Termine per Klick in die Historie |
| Erinnerungen | Fällige HU und Services, vorbereitete Nachricht per E-Mail, Telefon oder SMS, nur mit Einwilligung |
| Vorgemerkt | Arbeiten und Erinnerungen ohne festen Termin, mit oder ohne Kunde und Frist, per Klick zum Termin |
| Service-Reset | Schritt-für-Schritt-Anleitungen je Hersteller und Modell |
| Tipps & Tricks | Werkstattwissen nach Bereich und Hersteller |
| Start | Schnellsuche, heutige Termine, Vorgemerktes und fällige HU- und Servicetermine |
| Teilnahme an Terminen | Alle außer dem Ersteller können zu- oder absagen, Farben in Tages-, Wochen- und Monatsansicht, einzelne Benutzer in der Verwaltung ausschließbar |
| Hersteller und Modelle | Suchfeld mit Auswahlliste (365 Hersteller, über 5000 Modelle), eigene Eingaben möglich, einheitliche Schreibweise |
| Anleitungen | Editor für Schritte, Unterpunkte, Abschnitte und Warnhinweise bei Service-Reset und Tipps |
| Statistik | Arbeiten, Termine und Kunden je Jahr mit Vorjahresvergleich, Zu- und Absagen je Person; eigene Zahlen, die beim Löschen erhalten bleiben |
| Fernseher | Anzeige an der Hebebühne, z. B. mit Raspberry Pi: Arbeitsansicht, Checkliste, Anleitungen Schritt für Schritt, Fotos. Fernbedienung per Handy, Design je Bildschirm, Raspberry Pi neu starten und ausschalten, hält sich selbst aktuell |
| Verwaltung | Mitarbeiterkonten, Backup, Protokoll (nur Administratoren). Rollen: Mitarbeiter, Manager, Administrator |
| Rechtliche Dokumente | Datenschutzunterlagen, aus Ihren Firmenangaben gefüllt, als Word-Datei oder PDF, dazu jährliche Löschprüfung |

## Aufbau

- `server/`: Webanwendung in PHP ab 8.1 mit SQLite, ohne weitere Pakete
- `desktop/`: Windows-Anwendung (Electron)
- `server/app/einrichten.sh` (auch als `pi/einrichten.sh`): richtet einen Raspberry Pi als Fernseher-Anzeige ein, mit eigenem Startbild (Bilder in `server/public/assets/pi/`). Der Server liefert es an gekoppelte Geräte aus, sie spielen Änderungen selbst ein. Bei jeder Änderung `VERSION` erhöhen; die letzte Zeile muss `# Ende des Skripts` bleiben
- `tools/kennzeichen-schrift.py`: erzeugt die FE-Schrift aus der amtlichen Abbildung (Anlage 4 FZV)
- `tests/e2e.js`: automatischer Test aller Abläufe
- `tests/mobile.js`: Test der Handy- und Tabletansicht
- `tests/legal.js`: Test der rechtlichen Dokumente
- `tests/calendar.js`: Test von Terminkalender und Erinnerungen
- `tests/roles.js`: Test der Rollen und des Datenbank-Updates
- `tests/tv.js`: Test von Fernseher, Fernbedienung und Checklisten
- `tests/pi.js`: Test der Selbstaktualisierung des Raspberry Pi, auch bei Fehlern und Stromausfall
- `tests/todos.js`: Test der Vormerkungen
- `tests/steps.js`: Test des Editors für Anleitungen
- `tests/cars.js`: Test der Hersteller- und Modellliste
- `tests/stats.js`: Test der Statistik und des Ausschlusses von den Zu- und Absagen
- `tests/plates.js`: Test der Schreibweise von Kennzeichen
- `tests/mfa.js`: Test von Passkeys, Authenticator-App und Notfallcodes

Installation: **[docs/INSTALLATION.md](docs/INSTALLATION.md)**

## Entwicklung

```sh
php -S localhost:8000 -t server/public   # Server lokal starten
node tests/e2e.js                        # Test (braucht Playwright)
cd desktop && npm ci && npm start        # Desktopanwendung starten
cd desktop && npm run dist               # Installer bauen (Windows, oder Linux mit Wine)
```

## Fahrzeugliste

`server/public/assets/cars.json` enthält eine Zeile je Hersteller: `a` = andere Schreibweisen, `m` = Modelle. Neue Modelle können dort direkt ergänzt werden.
Quellen: eigene Zusammenstellung, [auto-parts-db](https://www.npmjs.com/package/auto-parts-db) (MIT), Fahrzeugregister [Traficom](https://opendata.traficom.fi/) ([CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), über fi-vehicle-catalog, gefiltert und umbenannt), abgeglichen mit EEA (CC BY 4.0) und RDW.
