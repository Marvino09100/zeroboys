<?php
declare(strict_types=1);

/**
 * Alle Formulare an einer Stelle.
 * Feld: [Beschriftung, Typ, Höchstlänge, Zusatzangaben]
 */
function entity(string $typ): array
{
    $all = [
        'kunde' => [
            'table' => 'customers', 'new' => 'Neuer Kunde', 'edit' => 'Kunde bearbeiten', 'parent' => null, 'page' => 'kunde',
            'fields' => [
                'salutation' => ['Anrede', 'select', 20, ['options' => ['', 'Frau', 'Herr', 'Divers', 'Firma'], 'free' => true]],
                'company' => ['Firma', 'text', 120],
                'first_name' => ['Vorname', 'text', 80],
                'last_name' => ['Nachname', 'text', 80, ['hint' => 'Nachname oder Firma ist erforderlich']],
                'street' => ['Straße und Hausnummer', 'text', 120, ['wide' => true]],
                'zip' => ['PLZ', 'text', 10],
                'city' => ['Ort', 'text', 80],
                'phone' => ['Telefon', 'tel', 40],
                'mobile' => ['Mobil', 'tel', 40],
                'email' => ['E-Mail', 'email', 160, ['wide' => true]],
                'notes' => ['Notizen', 'textarea', 5000, ['hint' => 'Nur Sachliches zu Auftrag und Fahrzeug, der Kunde kann Auskunft verlangen']],
                'privacy_date' => ['Datenschutzhinweise erhalten am', 'date', 10, ['hint' => 'Bei der Erfassung aushändigen oder zusenden']],
                'consent_date' => ['Einwilligung in Erinnerungen vom', 'date', 10, ['hint' => 'Nur mit unterschriebener Einwilligung. Bei Widerruf leeren.']],
                'consent_ways' => ['Erlaubte Kontaktwege für Erinnerungen', 'checks', 60, ['options' => CONTACT_WAYS]],
            ],
        ],
        'fahrzeug' => [
            'table' => 'vehicles', 'new' => 'Neues Auto', 'edit' => 'Fahrzeug bearbeiten', 'parent' => ['customer_id', 'kunde'], 'page' => 'fahrzeug',
            'fields' => [
                'make' => ['Hersteller', 'make', 60, ['required' => true]],
                'model' => ['Modell', 'model', 80, ['required' => true]],
                'plate' => ['Kennzeichen', 'plate', 15, ['upper' => true, 'ph' => 'HGW M 201', 'hint' => 'Mit Leerzeichen zwischen Ort, Buchstaben und Zahl']],
                'vin' => ['Fahrgestellnummer (FIN)', 'vin', 17, ['upper' => true]],
                'hsn' => ['HSN (Schlüssel 2.1)', 'text', 4, ['upper' => true]],
                'tsn' => ['TSN (Schlüssel 2.2)', 'text', 10, ['upper' => true]],
                'first_reg' => ['Erstzulassung', 'date', 10],
                'engine' => ['Motor / Leistung', 'text', 80, ['ph' => '2.0 TDI, 110 kW']],
                'fuel' => ['Kraftstoff', 'select', 20, ['options' => ['', 'Benzin', 'Diesel', 'Hybrid', 'Elektro', 'LPG', 'CNG', 'Sonstiges'], 'free' => true]],
                'km' => ['Kilometerstand', 'number', 7],
                'hu' => ['Nächste HU (TÜV)', 'month', 7],
                'notes' => ['Notizen', 'textarea', 5000],
            ],
        ],
        'eintrag' => [
            'table' => 'history', 'new' => 'Neuer Service- / Reparatureintrag', 'edit' => 'Eintrag bearbeiten', 'parent' => ['vehicle_id', 'fahrzeug'], 'page' => null,
            'fields' => [
                'date' => ['Datum', 'date', 10, ['required' => true]],
                'kind' => ['Art', 'select', 20, ['required' => true, 'options' => ['Service', 'Reparatur', 'HU/AU', 'Reifen', 'Diagnose', 'Sonstiges']]],
                'title' => ['Kurzbeschreibung', 'text', 150, ['required' => true, 'ph' => 'z. B. Ölservice mit Filterwechsel']],
                'km' => ['Kilometerstand', 'number', 7],
                'description' => ['Durchgeführte Arbeiten', 'textarea', 10000],
                'parts' => ['Verbaute Teile / Material', 'textarea', 5000],
                'next_date' => ['Nächster Service am', 'date', 10],
                'next_km' => ['Nächster Service bei km', 'number', 7],
            ],
        ],
        'termin' => [
            'table' => 'appointments', 'new' => 'Neuer Termin', 'edit' => 'Termin bearbeiten', 'parent' => null, 'page' => 'termin',
            'fields' => [
                'guest' => ['Oder Name und Telefon', 'text', 120, ['wide' => true, 'hint' => 'Nur wenn die Person noch nicht als Kunde erfasst ist. Solche Termine werden nach 12 Monaten automatisch gelöscht.']],
                'title' => ['Was ist zu tun?', 'text', 150, ['required' => true, 'ph' => 'z. B. Inspektion, Bremsen prüfen']],
                'kind' => ['Art', 'select', 20, ['required' => true, 'options' => ['Service', 'Reparatur', 'HU/AU', 'Reifen', 'Diagnose', 'Sonstiges']]],
                'date' => ['Datum', 'date', 10, ['required' => true]],
                'status' => ['Status', 'select', 20, ['required' => true, 'options' => ['Geplant', 'Erledigt', 'Abgesagt']]],
                'start' => ['Von', 'time', 5, ['required' => true]],
                'until' => ['Bis', 'time', 5, ['required' => true]],
                'notes' => ['Notizen', 'textarea', 5000],
            ],
        ],
        'vormerkung' => [
            'table' => 'todos', 'new' => 'Neue Vormerkung', 'edit' => 'Vormerkung bearbeiten', 'parent' => null, 'page' => 'vormerkung',
            'fields' => [
                'guest' => ['Oder Name und Telefon', 'text', 120, ['wide' => true, 'hint' => 'Nur wenn die Person noch nicht als Kunde erfasst ist. Ohne Kunde bleibt beides leer.']],
                'title' => ['Was ist zu tun?', 'text', 150, ['required' => true, 'ph' => 'z. B. Zahnriemen wechseln, Teile bestellen']],
                'due' => ['Spätestens bis', 'date', 10, ['hint' => 'Kann leer bleiben']],
                'notes' => ['Notizen', 'textarea', 5000],
            ],
        ],
        'tipp' => [
            'table' => 'tips', 'new' => 'Neuer Tipp', 'edit' => 'Tipp bearbeiten', 'parent' => null, 'page' => 'tipp',
            'fields' => [
                'title' => ['Titel', 'text', 150, ['required' => true, 'wide' => true]],
                'category' => ['Bereich', 'select', 40, ['required' => true, 'options' => ['Allgemein', 'Motor', 'Getriebe', 'Bremsen', 'Fahrwerk', 'Elektrik', 'Klima', 'Karosserie', 'Diagnose', 'Werkzeug']]],
                'make' => ['Hersteller', 'make', 60, ['hint' => 'Leer lassen, wenn der Tipp für alle gilt']],
                'model' => ['Modell', 'model', 80],
                'body' => ['Beschreibung', 'steps', 20000, ['required' => true, 'mode' => 'tipp']],
            ],
        ],
        'reset' => [
            'table' => 'resets', 'new' => 'Neuer Service-Reset', 'edit' => 'Service-Reset bearbeiten', 'parent' => null, 'page' => 'reset',
            'fields' => [
                'make' => ['Hersteller', 'make', 60, ['required' => true]],
                'model' => ['Modell', 'model', 80, ['required' => true, 'ph' => 'z. B. Golf VII']],
                'year_from' => ['Baujahr von', 'number', 4],
                'year_to' => ['Baujahr bis', 'number', 4],
                'kind' => ['Was wird zurückgesetzt?', 'select', 40, ['required' => true, 'options' => ['Ölservice', 'Inspektion', 'Öl + Inspektion', 'Bremsen', 'Reifendruck', 'Sonstiges']]],
                'tools' => ['Benötigtes Werkzeug / Gerät', 'text', 150, ['ph' => 'z. B. ohne Gerät möglich']],
                'steps' => ['Schritte', 'steps', 20000, ['required' => true, 'mode' => 'reset']],
                'notes' => ['Hinweise', 'textarea', 5000],
            ],
        ],
    ];
    return $all[$typ] ?? fail(404, 'Diese Seite gibt es nicht.');
}

function valid_date(string $v): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v && $v >= '1900-01-01';
}

/** Liest und prüft Eingaben nach den Feldangaben. Gibt [Werte, Fehler je Feld] zurück. */
function read_fields(array $fields): array
{
    $data = $err = [];
    foreach ($fields as $name => $f) {
        [$label, $type, $max] = $f;
        $o = $f[3] ?? [];
        $v = str_replace("\r\n", "\n", post($name));
        if ($type === 'checks') {
            $v = implode(', ', array_intersect($o['options'], array_filter((array) ($_POST[$name] ?? []), 'is_string')));
        }
        if ($type === 'time' && preg_match('/^(\d{1,2})[:.](\d{2})$/', $v, $m)) {
            $v = sprintf('%02d:%s', $m[1], $m[2]);
        }
        if (!in_array($type, ['textarea', 'steps'], true)) {
            $v = preg_replace('/\s+/u', ' ', $v);
        }
        if (!empty($o['upper'])) {
            $v = mb_strtoupper($v);
        }
        if ($type === 'plate') {
            $v = plate_format($v);
        }
        if ($type === 'make') {
            $v = car_make($v);
        }
        if ($type === 'model') {
            $v = car_model($data['make'] ?? '', $v);
        }
        if ($type === 'number') {
            $v = str_replace(['.', ' '], '', $v); // "120.000" ist im Deutschen 120000
        }
        if ($type === 'month' && preg_match('~^(\d{1,2})[./-](\d{4})$~', $v, $m)) {
            $v = sprintf('%s-%02d', $m[2], $m[1]);
        }
        if ($type === 'date' && preg_match('~^(\d{1,2})\.(\d{1,2})\.(\d{4})$~', $v, $m)) {
            $v = sprintf('%s-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if ($v === '') {
            if (!empty($o['required'])) {
                $err[$name] = "$label ist erforderlich.";
            }
        } elseif (mb_strlen($v) > $max) {
            $err[$name] = "Höchstens $max Zeichen.";
        } elseif ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
            $err[$name] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
        } elseif ($type === 'number' && !ctype_digit($v)) {
            $err[$name] = 'Bitte eine ganze Zahl eingeben.';
        } elseif ($type === 'date' && !valid_date($v)) {
            $err[$name] = 'Bitte ein gültiges Datum eingeben.';
        } elseif ($type === 'plate' && plate_unclear($v)) {
            $err[$name] = 'Bitte mit Leerzeichen zwischen Ort und Buchstaben eingeben, z. B. HGW M 201.';
        } elseif ($type === 'time' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
            $err[$name] = 'Bitte eine Uhrzeit eingeben, z. B. 08:30.';
        } elseif ($type === 'month' && !valid_date("$v-01")) {
            $err[$name] = 'Bitte Monat und Jahr eingeben, z. B. 03/2027.';
        } elseif ($type === 'vin' && !preg_match('/^[A-Z0-9]{5,17}$/', $v)) {
            $err[$name] = 'Nur Buchstaben und Ziffern, höchstens 17 Zeichen.';
        } elseif ($type === 'select' && !in_array($v, $o['options'], true)) {
            $err[$name] = 'Bitte einen Wert aus der Liste wählen.';
        }
        $data[$name] = $v;
    }
    return [$data, $err];
}

/** Wie read_fields, zusätzlich mit den Regeln der jeweiligen Art. */
function read_form(string $typ): array
{
    [$data, $err] = read_fields(entity($typ)['fields']);
    if ($typ === 'kunde' && ($data['consent_date'] === '') !== ($data['consent_ways'] === '')) {
        $err[$data['consent_date'] === '' ? 'consent_date' : 'consent_ways'] ??= 'Bitte Datum und Kontaktwege zusammen angeben.';
    }
    if ($typ === 'kunde' && $data['last_name'] === '' && $data['company'] === '') {
        $err['last_name'] = 'Bitte Nachname oder Firma eingeben.';
    }
    if ($typ === 'termin' || $typ === 'vormerkung') {
        $v = post('vehicle_id') !== '' ? row('SELECT id, customer_id FROM vehicles WHERE id = ?', [(int) post('vehicle_id')]) : null;
        $data['vehicle_id'] = $v ? (int) $v['id'] : null;
        $data['customer_id'] = $v ? (int) $v['customer_id'] : (val('SELECT id FROM customers WHERE id = ?', [(int) post('customer_id')]) ?: null);
        if ($data['customer_id']) {
            $data['guest'] = '';
            unset($err['guest']);
        } elseif ($typ === 'termin' && $data['guest'] === '') {
            $err['guest'] = 'Bitte oben einen Kunden auswählen oder hier einen Namen eintragen.';
        }
        if ($typ === 'termin' && !isset($err['start']) && !isset($err['until']) && $data['until'] <= $data['start']) {
            $err['until'] = 'Das Ende muss nach dem Beginn liegen.';
        }
    }
    if ($typ === 'reset') {
        foreach (['year_from', 'year_to'] as $y) {
            if ($data[$y] !== '' && !isset($err[$y]) && ($data[$y] < 1900 || $data[$y] > 2100)) {
                $err[$y] = 'Bitte vierstelliges Jahr eingeben.';
            }
        }
        if (!isset($err['year_from']) && !isset($err['year_to']) && $data['year_from'] !== '' && $data['year_to'] !== '' && (int) $data['year_from'] > (int) $data['year_to']) {
            $err['year_to'] = 'Das Endjahr liegt vor dem Startjahr.';
        }
    }
    if ($typ === 'eintrag' && !isset($err['date']) && !isset($err['next_date']) && $data['next_date'] !== '' && $data['next_date'] <= $data['date']) {
        $err['next_date'] = 'Muss nach dem Datum des Eintrags liegen.';
    }
    return [$data, $err];
}

/** Sucht mögliche Dubletten beim Neuanlegen. */
function find_duplicate(string $typ, array $d): ?array
{
    if ($typ === 'kunde') {
        $r = $d['last_name'] !== ''
            ? row('SELECT * FROM customers WHERE fold(last_name) = fold(?) AND fold(first_name) = fold(?) LIMIT 1', [$d['last_name'], $d['first_name']])
            : row('SELECT * FROM customers WHERE fold(company) = fold(?) LIMIT 1', [$d['company']]);
        return $r ? ['text' => 'Es gibt bereits einen Kunden „' . customer_name($r) . '“' . ($r['city'] !== '' ? " aus {$r['city']}" : '') . '.', 'url' => url('kunde', ['id' => $r['id']])] : null;
    }
    if ($typ === 'fahrzeug') {
        $r = row("SELECT v.*, c.first_name, c.last_name, c.company FROM vehicles v JOIN customers c ON c.id = v.customer_id
            WHERE (? <> '' AND compact(v.plate) = compact(?)) OR (? <> '' AND v.vin = ?) LIMIT 1", [$d['plate'], $d['plate'], $d['vin'], $d['vin']]);
        return $r ? ['text' => "Kennzeichen oder FIN ist bereits erfasst: {$r['make']} {$r['model']} von " . customer_name($r) . '.', 'url' => url('fahrzeug', ['id' => $r['id']])] : null;
    }
    if ($typ === 'termin' && $d['vehicle_id']) {
        $r = row("SELECT * FROM appointments WHERE vehicle_id = ? AND status = 'Geplant' AND date >= ? ORDER BY date LIMIT 1", [$d['vehicle_id'], date('Y-m-d')]);
        return $r ? ['text' => "Für dieses Fahrzeug gibt es schon einen Termin am " . de_date($r['date']) . " um {$r['start']} Uhr: {$r['title']}.", 'url' => url('termin', ['id' => $r['id']])] : null;
    }
    return null;
}

/** Speichert einen Datensatz. Gibt die ID zurück oder null, wenn jemand anders ihn inzwischen geändert hat. */
function save_entity(string $typ, array $data, ?int $id, ?int $parentId, int $version): ?int
{
    $e = entity($typ);
    foreach ($e['fields'] as $name => $f) {
        if ($f[1] === 'number') {
            $data[$name] = $data[$name] === '' ? null : (int) $data[$name];
        }
    }
    $uid = current_user()['id'];
    return transaction(function () use ($typ, $e, $data, $id, $parentId, $version, $uid) {
        $cols = array_keys($data); // Spaltennamen stammen aus entity(), nie aus der Anfrage
        if ($id !== null) {
            $set = implode(', ', array_map(fn ($c) => "$c = ?", $cols));
            $st = q("UPDATE {$e['table']} SET $set, version = version + 1, updated_at = ?, updated_by = ? WHERE id = ? AND version = ?",
                [...array_values($data), now(), $uid, $id, $version]);
            if ($st->rowCount() === 0) {
                return null;
            }
        } else {
            $row = $data + ['created_at' => now(), 'created_by' => $uid, 'updated_at' => now(), 'updated_by' => $uid];
            if ($e['parent']) {
                $row[$e['parent'][0]] = $parentId;
            }
            q("INSERT INTO {$e['table']} (" . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
        }
        $newId = $id ?? (int) db()->lastInsertId();
        if ($typ === 'eintrag' && $data['km'] !== null) {
            // Kilometerstand am Fahrzeug mitführen, aber nie zurückdrehen. Ein offenes Formular bemerkt das über version.
            q('UPDATE vehicles SET km = ?, version = version + 1 WHERE id = (SELECT vehicle_id FROM history WHERE id = ?) AND COALESCE(km, 0) < ?', [$data['km'], $newId, $data['km']]);
        }
        audit($id === null ? 'Angelegt' : 'Geändert', $typ, $newId);
        return $newId;
    });
}
