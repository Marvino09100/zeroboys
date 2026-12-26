<?php
// Diese Datei nach config.php kopieren und anpassen. config.php wird nicht eingecheckt.
return [
    // Endgültige Adresse mit https, ohne Schrägstrich am Ende. Pflicht: Login-Links und Google brauchen sie.
    'base_url'  => 'https://www.example.de',
    'site_name' => 'ZeroBoys',
    'timezone'  => 'Europe/Berlin',

    // Wer sich mit dieser Adresse anmeldet, ist Admin. Mehrere mit Komma trennen.
    'admin_email' => 'admin@example.de',

    // Mailversand. Zugangsdaten stehen beim Hoster unter "E-Mail / SMTP".
    // Port 465 = TLS, Port 587 = STARTTLS. Ohne smtp_host wird PHP mail() benutzt.
    'mail_from' => 'login@example.de',
    'smtp_host' => '',
    'smtp_port' => '465',
    'smtp_user' => '',
    'smtp_pass' => '',

    // Aktive Sprachen. Dateien liegen in lang/. es und fr sind vorbereitet,
    // brauchen für die Einträge aber den Übersetzer (openai_key).
    'languages' => 'de,en',

    // Übersetzer: Schlüssel von platform.openai.com. Leer = aus.
    'openai_key'   => '',
    'openai_model' => 'gpt-4o-mini',

    // Nur nötig, wenn der Hoster Cronjobs per URL aufruft: /cron?key=...
    'cron_key'  => '',

    'db_path'   => __DIR__ . '/data/site.sqlite',
];
