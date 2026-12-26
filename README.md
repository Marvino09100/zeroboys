# ZeroBoys: GTA-6-Checkliste

Easter Eggs, Cheats, Geheimnisse, Tipps, Fundorte, Tresor-Codes und Sammelobjekte zum Abhaken.
PHP und SQLite, keine weiteren Abhängigkeiten.

## Lokal starten

    cp config.sample.php config.php   # base_url auf http://localhost:8000 setzen, 'mail_log' => '/tmp/mail.txt' ergänzen
    php -S localhost:8000 -t public public/index.php
    php tests/run.php

Die Datenbank mit dem Startbestand entsteht beim ersten Aufruf in `data/`.

## Online stellen

1. Webhosting mit PHP ab 8.2 und den Erweiterungen `pdo_sqlite`, `curl`, `dom`, `mbstring`.
2. Alle Dateien hochladen. Die Domain auf den Ordner `public/` zeigen lassen. Geht das nicht, übernimmt die
   `.htaccess` im Hauptordner die Weiterleitung (Apache).
3. `config.sample.php` nach `config.php` kopieren und ausfüllen: `base_url`, `admin_email`, Mailzugang.
4. `data/` muss für PHP beschreibbar sein.
5. Seite öffnen, unter „Anmelden“ die Admin-Adresse eingeben, Link aus der Mail öffnen. `/admin` ist dann frei.
6. Unter „Rechtstexte“ Impressum und Datenschutz ausfüllen.
7. Cronjob für die automatische Suche einrichten, zum Beispiel alle sechs Stunden:

       0 */6 * * * php /pfad/zur/seite/bin/scan.php

   Kann der Hoster nur Adressen aufrufen: `cron_key` setzen und `https://domain/cron?key=...` eintragen.
8. In der Google Search Console anmelden und `https://domain/sitemap.xml` einreichen.

nginx: `root .../public; location / { try_files $uri /index.php$is_args$args; }`

Prüfen, dass `https://domain/config.php` und `https://domain/data/site.sqlite` nicht erreichbar sind.

## So arbeitet die Seite

- **Suche nach Neuem:** `bin/scan.php` liest die Feeds unter „Quellen“, filtert nach GTA 6 und Thema, entfernt Doppeltes und legt
  Vorschläge an. Online geht nichts ohne Freischaltung.
- **Karte:** `/karte`, selbst gezeichnet in `public/assets/map.js`. Ortsnamen und Raster stehen in `seed/places.php`. Einträge erscheinen
  dort, sobald sie im Adminbereich eine Position haben. Angemeldete Nutzer tragen eigene Orte ein, freigeschaltet wird unter „Orte“.
- **Anmeldung:** nur per Link. Er gilt 15 Minuten und einmal. Admin ist, wer in `admin_email` steht.
- **Sprachen:** Deutsch ist die Ausgangssprache, Englisch liegt bei. Spanisch und Französisch sind für die Oberfläche fertig.
  Mit `openai_key` und `'languages' => 'de,en,es,fr'` übersetzt der Cronjob alle fehlenden Einträge. Weitere Sprache: `lang/en.php`
  kopieren und übersetzen.
- **Sicherung:** `data/site.sqlite` enthält alles.
