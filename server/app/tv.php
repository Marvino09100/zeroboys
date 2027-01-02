<?php
declare(strict_types=1);

// Werkstatt-Fernseher: Das Gerät zeigt nur an, gesteuert wird mit einem angemeldeten Handy oder PC.
// Der Fernseher hat keine Anmeldung, sondern ein eigenes Geheimnis im Cookie. Damit lässt sich nichts ändern
// und nichts abrufen außer dem, was gerade für ihn freigegeben ist. Kundennamen und Notizen kommen dort nie an.

const TV_KINDS = ['fahrzeug', 'termin', 'tipp', 'reset'];
const TV_IDLE = [15 => '15 Minuten', 30 => '30 Minuten', 60 => '1 Stunde', 120 => '2 Stunden', 240 => '4 Stunden'];
const PAIR_TTL = 600;
const PHOTO_MAX = 4 * 1024 * 1024;

/** Übliche Punkte als Startpunkt für die Checkliste, vor dem Übernehmen änderbar. */
const CHECKLISTS = [
    'Service' => ['Probefahrt und Mängel notieren', 'Motoröl ablassen', 'Ölfilter ersetzen', 'Ablassschraube mit neuer Dichtung anziehen', 'Öl auffüllen und Stand prüfen', 'Innenraumfilter prüfen', 'Luftfilter prüfen', 'Bremsen prüfen', 'Reifen und Luftdruck prüfen', 'Beleuchtung prüfen', 'Flüssigkeiten prüfen', 'Service zurücksetzen', 'Radschrauben mit Drehmoment angezogen', 'Probefahrt'],
    'Reparatur' => ['Fehler nachvollzogen', 'Ursache gefunden', 'Teile vollständig', 'Reparatur durchgeführt', 'Drehmomente geprüft', 'Fehlerspeicher gelöscht', 'Funktion geprüft', 'Probefahrt'],
    'HU/AU' => ['Fahrzeugschein vorhanden', 'Beleuchtung', 'Bremsen', 'Reifen und Profiltiefe', 'Achse und Lenkung', 'Auspuff', 'Scheiben und Wischer', 'Warndreieck, Weste, Verbandkasten', 'Fehlerspeicher ausgelesen'],
    'Reifen' => ['Zustand und Profiltiefe geprüft', 'Räder gewechselt', 'Radschrauben mit Drehmoment angezogen', 'Luftdruck eingestellt', 'Reifendruckkontrolle angelernt', 'Räder beschriftet und eingelagert', 'Hinweis zum Nachziehen gegeben'],
    'Diagnose' => ['Batteriespannung geprüft', 'Fehlerspeicher ausgelesen', 'Fehlercodes notiert', 'Sichtprüfung', 'Messwerte geprüft', 'Ergebnis festgehalten'],
];

/* ---------- Checkliste eines Termins ---------- */

function checklist(int $appointment): array
{
    return rows('SELECT i.*, u.name AS who FROM checklist i LEFT JOIN users u ON u.id = i.done_by WHERE appointment_id = ? ORDER BY i.id', [$appointment]);
}

/** Abhaken, ergänzen und entfernen. Gibt eine Fehlermeldung zurück oder null. */
function checklist_action(string $action, int $appointment): ?string
{
    if ($action === 'haken') {
        $done = post('erledigt') === '1';
        q('UPDATE checklist SET done_at = ?, done_by = ? WHERE id = ? AND appointment_id = ?', [$done ? now() : null, $done ? current_user()['id'] : null, (int) post('punkt'), $appointment]);
        return null;
    }
    if ($action === 'punktweg') {
        q('DELETE FROM checklist WHERE id = ? AND appointment_id = ?', [(int) post('punkt'), $appointment]);
        return null;
    }
    $new = array_values(array_filter(array_map(fn ($s) => trim(preg_replace('/\s+/u', ' ', $s)), explode("\n", post('punkte'))), fn ($s) => $s !== ''));
    if (!$new) {
        return 'Bitte mindestens einen Punkt eingeben.';
    }
    return transaction(function () use ($new, $appointment) {
        if (max(array_map('mb_strlen', $new)) > 150) {
            return 'Ein Punkt darf höchstens 150 Zeichen lang sein.';
        }
        if (count($new) + (int) val('SELECT COUNT(*) FROM checklist WHERE appointment_id = ?', [$appointment]) > 60) {
            return 'Eine Checkliste kann höchstens 60 Punkte haben.';
        }
        foreach ($new as $text) {
            q('INSERT INTO checklist (appointment_id, text) VALUES (?, ?)', [$appointment, $text]);
        }
        return null;
    });
}

/** Liste zum Abhaken. $url nimmt die Formulare entgegen, $edit erlaubt auch das Entfernen von Punkten. */
function checklist_ticks(array $items, string $url, bool $edit): void
{ ?>
    <ul class="card list checks">
        <?php foreach ($items as $i): $done = $i['done_at'] !== null; ?>
            <li<?= $done ? ' class="done"' : '' ?>>
                <form method="post" action="<?= h($url) ?>"><?= csrf_field() ?><input type="hidden" name="punkt" value="<?= (int) $i['id'] ?>"><input type="hidden" name="erledigt" value="<?= $done ? 0 : 1 ?>">
                    <button class="tick" name="aktion" value="haken" aria-pressed="<?= $done ? 'true' : 'false' ?>"><span aria-hidden="true"><?= $done ? '✓' : '' ?></span><span class="grow"><?= h($i['text']) ?><?php if ($done): ?><small> <?= h(trim(($i['who'] ?? '') . ' ' . date('H:i', strtotime($i['done_at'])))) ?></small><?php endif ?></span></button></form>
                <?php if ($edit): ?><form method="post" action="<?= h($url) ?>"><?= csrf_field() ?><input type="hidden" name="punkt" value="<?= (int) $i['id'] ?>"><button class="drop" name="aktion" value="punktweg" aria-label="Entfernen: <?= h($i['text']) ?>">×</button></form><?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php }

/** Abschnitt auf der Terminseite. */
function checklist_section(array $a): void
{
    $items = checklist((int) $a['id']);
    $url = url('termin', ['id' => $a['id']]);
    $draft = get('vorlage') === '1' ? implode("\n", CHECKLISTS[$a['kind']] ?? []) : ''; ?>
    <div class="head" id="checkliste"><h2>Checkliste<?= $items ? ' (' . count(array_filter($items, fn ($i) => $i['done_at'] !== null)) . ' von ' . count($items) . ')' : '' ?></h2></div>
    <?php if ($items) {
        checklist_ticks($items, $url, true);
    } ?>
    <details class="card noprint"<?= $draft !== '' ? ' open' : '' ?>><summary><strong>+ Punkte hinzufügen</strong></summary>
        <form method="post" action="<?= h($url) ?>"><?= csrf_field() ?>
            <div class="field"><label for="punkte">Ein Punkt pro Zeile</label><textarea id="punkte" name="punkte" rows="<?= $draft !== '' ? 12 : 4 ?>" maxlength="9000"><?= "\n" . h($draft) ?></textarea></div>
            <div class="buttons"><button class="btn primary" name="aktion" value="punkte">Hinzufügen</button>
                <?php if ($draft === '' && isset(CHECKLISTS[$a['kind']])): ?><a class="btn" href="<?= h($url . '&vorlage=1#checkliste') ?>">Vorlage „<?= h($a['kind']) ?>“ laden</a><?php endif ?></div>
        </form></details>
<?php }

/* ---------- Fernseher verwalten ---------- */

function tv_cookie(): string
{
    return is_https() ? '__Host-wis-tv' : 'wis-tv';
}

function photo_dir(): string
{
    $dir = data_dir() . '/tvfotos';
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('Ordner für Fotos kann nicht angelegt werden.');
    }
    return $dir;
}

/** Legt fest, was der Fernseher zeigt. Ohne Angaben erscheint das Ruhebild. Ein altes Foto wird sofort gelöscht. */
function screen_show(array $s, string $kind = '', ?int $id = null, string $photo = '', int $pages = -1): void
{
    q('UPDATE screens SET show_kind = ?, show_id = ?, photo = ?, pos = 0, zoom = 0, pages = ?, changed_at = ? WHERE id = ?', [$kind, $id, $photo, $pages, time(), $s['id']]);
    if ($s['photo'] !== '' && $s['photo'] !== $photo) {
        @unlink(photo_dir() . '/' . $s['photo']);
    }
}

function delete_screen(array $s): void
{
    screen_show($s);
    q('DELETE FROM screens WHERE id = ?', [$s['id']]);
}

function screen(int $id): ?array
{
    $s = row('SELECT * FROM screens WHERE id = ?', [$id]);
    // Nach der eingestellten Zeit zurück zum Ruhebild
    if ($s && $s['show_kind'] !== '' && $s['changed_at'] < time() - 60 * $s['idle_min']) {
        screen_show($s);
        $s = row('SELECT * FROM screens WHERE id = ?', [$id]);
    }
    return $s;
}

function screens(): array
{
    return array_values(array_filter(array_map(fn ($r) => screen((int) $r['id']), rows('SELECT id FROM screens ORDER BY fold(name), id'))));
}

function screen_online(array $s): bool
{
    return $s['last_seen'] > time() - 40;
}

/** Termin, dessen Checkliste zur Anzeige gehört: der gezeigte selbst oder der heutige des Fahrzeugs. */
function screen_appointment(string $kind, ?int $id): ?array
{
    return match ($kind) {
        'termin' => row(APPOINTMENT_SQL . ' WHERE a.id = ?', [$id]),
        'fahrzeug' => row(APPOINTMENT_SQL . " WHERE a.vehicle_id = ? AND a.date = ? AND a.status <> 'Abgesagt' ORDER BY a.status = 'Erledigt', a.start, a.id LIMIT 1", [$id, date('Y-m-d')]),
        default => null,
    };
}

/** Knopf „Auf Fernseher zeigen“ auf Fahrzeug, Termin, Tipp und Service-Reset. */
function cast_button(string $kind, int $id): void
{
    $list = rows('SELECT id, name FROM screens ORDER BY fold(name), id');
    if (!$list) {
        return;
    }
    $form = function (array $s, string $label) use ($kind, $id) { ?>
        <form method="post" action="<?= h(url('fernseher', ['id' => $s['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="art" value="<?= $kind ?>"><input type="hidden" name="ziel" value="<?= $id ?>"><button class="btn" name="aktion" value="zeigen"><?= h($label) ?></button></form>
    <?php };
    if (count($list) === 1) {
        $form($list[0], 'Auf Fernseher zeigen');
        return;
    } ?>
    <details class="cast"><summary class="btn">Auf Fernseher zeigen</summary><div><?php foreach ($list as $s) {
        $form($s, $s['name']);
    } ?></div></details>
<?php }

/* ---------- Gerät neu starten und ausschalten ---------- */

/*
 * Der Browser am Raspberry Pi darf das Gerät nicht steuern. Dafür läuft dort ein kleiner Dienst (pi/einrichten.sh) mit
 * eigenem Schlüssel, der alle paar Sekunden nach einem Befehl fragt. Der Browser nennt dem Server nur die Prüfsumme des
 * Schlüssels, so gehören Dienst und Fernseher zusammen, ohne dass das Gerät noch einmal gekoppelt werden muss.
 */
const DEVICE_COMMANDS = ['neustart' => 'Wird neu gestartet …', 'ausschalten' => 'Wird ausgeschaltet …'];

function device_ready(array $s): bool
{
    return $s['device_hash'] !== '' && $s['device_seen'] > time() - 40;
}

/** Hinweis auf dem Bildschirm, solange der Befehl gerade ausgeführt wird. */
function device_notice(array $s): ?string
{
    return $s['command'] !== '' && $s['command_at'] > time() - 25 ? DEVICE_COMMANDS[$s['command']] ?? null : null;
}

/** Bildschirm zum Schlüssel, den der Dienst mitschickt. */
function device_screen(): ?array
{
    header('Content-Type: text/plain; charset=utf-8');
    $key = $_SERVER['HTTP_X_WIS_GERAET'] ?? '';
    $id = preg_match('/^[0-9a-f]{64}$/', $key) ? val('SELECT id FROM screens WHERE device_hash = ?', [hash('sha256', $key)]) : false;
    return $id ? screen((int) $id) : null;
}

/** Antwortet dem Dienst mit einem Wort. Jeder Befehl wird nur einmal und nur kurz nach dem Antippen ausgeliefert. */
function device_poll(): void
{
    $s = device_screen();
    if (!$s) {
        echo 'unbekannt';
        return;
    }
    if ($s['device_seen'] < time() - 10) {
        q('UPDATE screens SET device_seen = ? WHERE id = ?', [time(), $s['id']]);
    }
    $open = $s['command'] !== '' && !$s['command_sent'] && $s['command_at'] > time() - 60;
    echo $open && q('UPDATE screens SET command_sent = 1 WHERE id = ? AND command_sent = 0', [$s['id']])->rowCount() === 1 ? $s['command'] : 'nichts';
}

/* ---------- Software auf dem Gerät aktuell halten ---------- */

/*
 * Der Pi fragt nachts und nach dem Einschalten, ob dieses Skript noch zu seinem passt. Wenn nicht, holt er es ab, spielt es
 * ein und prüft danach selbst, ob die Anzeige läuft (wis-tv-update in einrichten.sh). Was hier liegt, läuft auf dem Pi mit allen Rechten: Der Server muss so gut geschützt sein wie das Gerät.
 */
const DEVICE_SCRIPT = __DIR__ . '/einrichten.sh';

/** Beantwortet die Anfrage mit „Prüfsumme frei|belegt Sekunden“ oder liefert das Skript aus. Nur für gekoppelte Geräte. */
function device_update(): void
{
    $s = device_screen();
    if (!$s || !is_file(DEVICE_SCRIPT)) {
        echo 'unbekannt';
        return;
    }
    if (get('update') === 'skript') {
        readfile(DEVICE_SCRIPT);
        return;
    }
    if (preg_match('/^\d{1,3}(\.\d{1,3}){1,3}$/D', get('version')) && preg_match('/^[0-9a-f]{64}$/D', get('summe')) && in_array(get('meldung'), ['ok', 'probe', 'fehler'], true)) {
        q('INSERT INTO screen_software (screen_id, version, hash, state, at) VALUES (?, ?, ?, ?, ?)
            ON CONFLICT(screen_id) DO UPDATE SET version = excluded.version, hash = excluded.hash, state = excluded.state, at = excluded.at', [$s['id'], get('version'), get('summe'), get('meldung'), time()]);
    }
    echo hash_file('sha256', DEVICE_SCRIPT), $s['show_kind'] === '' ? ' frei ' : ' belegt ', max(0, time() - $s['last_seen']);
}

/** Stand für die Anzeige im Menü: [Text, gibt es ein Problem]. null, wenn sich das Gerät noch nie gemeldet hat. */
function device_software(array $s): ?array
{
    $d = row('SELECT * FROM screen_software WHERE screen_id = ?', [$s['id']]);
    if (!$d) {
        return null;
    }
    $same = is_file(DEVICE_SCRIPT) && hash_equals(hash_file('sha256', DEVICE_SCRIPT), $d['hash']);
    return match (true) {
        $d['state'] === 'probe' => ["Version {$d['version']} wurde gerade eingespielt und wird geprüft.", false],
        $same => ["Version {$d['version']}, aktuell.", false],
        $d['state'] === 'fehler' => ["Die letzte Aktualisierung hat nicht geklappt. Das Gerät läuft mit der vorherigen Version {$d['version']} weiter.", true],
        default => ["Version {$d['version']}. Die neue Fassung wird in der nächsten Nacht oder nach dem nächsten Einschalten eingespielt, sobald der Bildschirm frei ist.", false],
    };
}

/* ---------- Design je Fernseher ---------- */

const TV_THEMES = ['petrol' => 'Petrol', 'schwarz' => 'Schwarz', 'blau' => 'Blau', 'gruen' => 'Grün', 'rot' => 'Rot', 'hell' => 'Hell'];
const TV_ACCENTS = ['tuerkis' => 'Türkis', 'gelb' => 'Gelb', 'orange' => 'Orange', 'gruen' => 'Grün', 'rot' => 'Rot', 'grau' => 'Grau'];
const TV_SIZES = ['klein' => 'Klein', 'normal' => 'Normal', 'gross' => 'Groß'];

function screen_design(array $s): array
{
    $d = json_decode($s['design'], true);
    return (is_array($d) ? $d : []) + ['theme' => 'petrol', 'accent' => 'tuerkis', 'size' => 'normal', 'clock' => true, 'qr' => true, 'text' => ''];
}

/** Jeder Mitarbeiter darf das Aussehen ändern. Was gezeigt werden darf, legt weiter die Verwaltung fest. */
function page_fernseherdesign(): void
{
    $s = screen(get_id()) ?? fail(404, 'Diesen Fernseher gibt es nicht mehr.');
    $url = url('fernseherdesign', ['id' => $s['id']]);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $err = design_action($s, post('aktion'));
        flash($err ?? 'Gespeichert. Der Fernseher zeigt das neue Design in wenigen Sekunden.', $err === null ? 'ok' : 'bad');
        redirect($url);
    }
    $d = screen_design($s);
    $image = (bool) val('SELECT 1 FROM screen_images WHERE screen_id = ?', [$s['id']]);
    render('Design', function () use ($s, $d, $url, $image) {
        crumbs(['Fernseher' => url('fernseher'), $s['name'] => url('fernseher', ['id' => $s['id']]), 'Design' => null]);
        $radios = function (string $name, string $label, array $options, bool $color) use ($d) { ?>
            <fieldset class="wide"><legend><?= h($label) ?></legend><div class="choices">
                <?php foreach ($options as $k => $text): ?><label class="choice"><input type="radio" name="<?= $name ?>" value="<?= $k ?>"<?= $d[$name] === $k ? ' checked' : '' ?>><?php if ($color): ?><span class="swatch <?= "$name-$k" ?>" aria-hidden="true"></span><?php endif ?> <?= h($text) ?></label><?php endforeach ?>
            </div></fieldset>
        <?php }; ?>
        <h1>Design: <?= h($s['name']) ?></h1>
        <form class="card form" method="post" action="<?= h($url) ?>" data-guard><?= csrf_field() ?>
            <?php $radios('theme', 'Hintergrund', TV_THEMES, true); $radios('accent', 'Akzentfarbe', TV_ACCENTS, true); $radios('size', 'Schriftgröße der Inhalte', TV_SIZES, false) ?>
            <fieldset class="wide"><legend>Ruhebild</legend><div class="choices">
                <label class="choice"><input type="checkbox" name="clock" value="1"<?= $d['clock'] ? ' checked' : '' ?>> Uhr und Datum</label>
                <label class="choice"><input type="checkbox" name="qr" value="1"<?= $d['qr'] ? ' checked' : '' ?>> QR-Code zur Fernbedienung</label></div></fieldset>
            <label class="wide">Eigener Text im Ruhebild<input name="text" maxlength="80" value="<?= h($d['text']) ?>" placeholder="z. B. Teamsitzung am Freitag um 16 Uhr" autocomplete="off"></label>
            <div class="buttons wide"><button class="btn primary" name="aktion" value="design">Speichern</button><button class="btn" name="aktion" value="standard">Standard wiederherstellen</button></div>
        </form>
        <h2>Hintergrundbild im Ruhebild</h2>
        <form class="card" method="post" action="<?= h($url) ?>" enctype="multipart/form-data" data-photo><?= csrf_field() ?><input type="hidden" name="aktion" value="bild">
            <label class="btn filebtn"><?= $image ? 'Anderes Bild auswählen' : 'Bild auswählen' ?><input type="file" accept="image/*"></label>
            <p class="error" role="alert" hidden></p><p class="hint">Am besten im Querformat. Das Bild erscheint abgeschwächt, damit die Schrift lesbar bleibt. Es bleibt gespeichert, bis Sie es entfernen.</p></form>
        <?php if ($image): ?><form method="post" action="<?= h($url) ?>"><?= csrf_field() ?><button class="btn" name="aktion" value="bildweg">Bild entfernen</button></form><?php endif;
    });
}

function design_action(array $s, string $action): ?string
{
    if ($action === 'bild') {
        [$file, $err] = uploaded_photo();
        if ($err !== null) {
            return $err;
        }
        $st = db()->prepare('INSERT INTO screen_images (screen_id, name, data) VALUES (?, ?, ?) ON CONFLICT(screen_id) DO UPDATE SET name = excluded.name, data = excluded.data');
        $st->bindValue(1, $s['id'], PDO::PARAM_INT);
        $st->bindValue(2, bin2hex(random_bytes(8)));
        $st->bindValue(3, file_get_contents($file), PDO::PARAM_LOB);
        $st->execute();
        return null;
    }
    if ($action === 'bildweg') {
        q('DELETE FROM screen_images WHERE screen_id = ?', [$s['id']]);
        return null;
    }
    $new = [];
    if ($action !== 'standard') {
        $new = ['theme' => post('theme'), 'accent' => post('accent'), 'size' => post('size'), 'clock' => post('clock') === '1', 'qr' => post('qr') === '1', 'text' => preg_replace('/\s+/u', ' ', post('text'))];
        if ($action !== 'design' || !isset(TV_THEMES[$new['theme']], TV_ACCENTS[$new['accent']], TV_SIZES[$new['size']])) {
            return 'Bitte eine Auswahl aus der Liste treffen.';
        }
        if (mb_strlen($new['text']) > 80) {
            return 'Der Text darf höchstens 80 Zeichen lang sein.';
        }
    }
    q('UPDATE screens SET design = ? WHERE id = ?', [$new ? json_encode($new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : '', $s['id']]);
    return null;
}

/* ---------- Inhalt für den Fernseher ---------- */

/** Baut den Bildschirminhalt. Gibt [Art, Überschrift für die Fernbedienung, HTML] zurück. */
function screen_view(array $s): array
{
    $id = (int) $s['show_id'];
    ob_start();
    $title = match ($s['show_kind']) {
        'fahrzeug', 'termin' => tv_job($s['show_kind'], $id),
        'tipp' => tv_tip($id),
        'reset' => tv_reset($id),
        'foto' => tv_photo($s['photo']),
        default => null,
    };
    $html = ob_get_clean();
    if ($title !== null) {
        return [$s['show_kind'], $title, $html];
    }
    ob_start();
    tv_idle($s);
    return ['', 'Ruhebild', ob_get_clean()];
}

function tv_job(string $kind, int $id): ?string
{
    $a = screen_appointment($kind, $id);
    $v = row('SELECT * FROM vehicles WHERE id = ?', [$kind === 'fahrzeug' ? $id : ($a['vehicle_id'] ?? 0)]);
    if ($kind === 'termin' ? !$a : !$v) {
        return null;
    }
    $car = $v ? "{$v['make']} {$v['model']}" : '';
    $items = $a ? checklist((int) $a['id']) : [];
    $hist = $v ? rows('SELECT date, km, title, kind FROM history WHERE vehicle_id = ? ORDER BY date DESC, id DESC LIMIT 6', [$v['id']]) : []; ?>
    <div class="tv-title"><h1><?= h($car ?: $a['title']) ?></h1><?= $v ? plate($v['plate']) : '' ?></div>
    <?php if ($a && $car !== ''): ?><p class="tv-job"><span><?= h($a['kind']) ?></span> <?= h($a['title']) ?></p><?php endif ?>
    <?php if ($v): ?><dl class="tv-facts">
        <?php foreach (['Motor' => $v['engine'], 'Kraftstoff' => $v['fuel'], 'Kilometer' => de_km($v['km']), 'Erstzulassung' => de_date($v['first_reg']), 'Nächste HU' => de_date($v['hu'])] as $k => $text): if ($text !== ''): ?>
            <div><dt><?= $k ?></dt><dd><?= h($text) ?></dd></div>
        <?php endif; endforeach ?></dl><?php endif ?>
    <div class="tv-cols">
        <?php if ($items): ?><section><h2>Checkliste <?= count(array_filter($items, fn ($i) => $i['done_at'] !== null)) ?> / <?= count($items) ?></h2>
            <ul class="tv-checks"><?php foreach ($items as $i): ?><li<?= $i['done_at'] !== null ? ' class="done"' : '' ?>><?= h($i['text']) ?></li><?php endforeach ?></ul></section><?php endif ?>
        <?php if ($hist): ?><section><h2>Letzte Arbeiten</h2>
            <ul class="tv-hist"><?php foreach ($hist as $e): ?><li><strong><?= h($e['title']) ?></strong><small><?= h(implode(' · ', array_filter([$e['kind'], de_date($e['date']), de_km($e['km'])]))) ?></small></li><?php endforeach ?></ul></section><?php endif ?>
    </div>
    <?php return $car !== '' ? $car : $a['title'];
}

function tv_tip(int $id): ?string
{
    if (!$t = row('SELECT * FROM tips WHERE id = ?', [$id])) {
        return null;
    } ?>
    <div class="tv-title"><h1><?= h($t['title']) ?></h1></div>
    <p class="tv-job"><span><?= h($t['category']) ?></span> <?= h(trim("{$t['make']} {$t['model']}") ?: 'Alle Hersteller') ?></p>
    <div class="tv-text"><?= steps_html($t['body'], false) ?></div>
    <?php return $t['title'];
}

function tv_reset(int $id): ?string
{
    if (!$r = row('SELECT * FROM resets WHERE id = ?', [$id])) {
        return null;
    } ?>
    <div class="tv-title"><h1><?= h("{$r['make']} {$r['model']}") ?></h1></div>
    <p class="tv-job"><span><?= h($r['kind']) ?></span> <?= h(implode(' · ', array_filter([years($r), $r['tools']]))) ?></p>
    <?php if ($r['notes'] !== ''): ?><p class="tv-note"><?= text($r['notes']) ?></p><?php endif ?>
    <div class="tv-steps"><?= steps_html($r['steps'], true) ?></div>
    <?php return "{$r['make']} {$r['model']}: {$r['kind']}";
}

function tv_photo(string $file): ?string
{
    if (!is_file(photo_dir() . '/' . $file)) {
        return null;
    } ?>
    <img class="tv-photo" src="<?= h(url('tv', ['foto' => $file])) ?>" alt="">
    <?php return 'Foto';
}

function tv_idle(array $s): void
{
    $list = $s['plan'] ? rows(APPOINTMENT_SQL . " WHERE a.date = ? AND a.status <> 'Abgesagt' ORDER BY a.start, a.id", [date('Y-m-d')]) : [];
    if (count($list) > 7) {
        $list = array_values(array_filter($list, fn ($a) => $a['status'] !== 'Erledigt')); // Platz für das, was noch kommt
    }
    $more = count($list) - 7;
    $d = screen_design($s);
    $image = val('SELECT name FROM screen_images WHERE screen_id = ?', [$s['id']]);
    // Bild minütlich leicht verschieben, damit sich nichts einbrennt ?>
    <?php if ($image): ?><img class="tv-bg" src="<?= h(url('tv', ['bild' => $image])) ?>" alt=""><?php endif ?>
    <div class="tv-idle shift-<?= (int) date('i') % 4 ?>">
        <?php if ($d['clock'] || $d['qr'] || $d['text'] !== ''): ?><div class="tv-now"><?php if ($d['text'] !== ''): ?><p class="tv-own"><?= h($d['text']) ?></p><?php endif ?>
            <?php if ($d['clock']): ?><p class="tv-clock"><?= date('H:i') ?></p><p><?= h(weekday(date('Y-m-d')) . ', ' . date('j') . '. ' . MONTHS[(int) date('n') - 1]) ?></p><?php endif ?>
            <?php if ($d['qr']): ?><div class="tv-qr"><?= qr_svg(tv_origin(url('fernseher', ['id' => $s['id']]))) ?></div><p class="tv-hint">Mit dem Handy steuern</p><?php endif ?></div><?php endif ?>
        <?php if ($s['plan']): ?><section><h2>Heute</h2>
            <?php if (!$list): ?><p class="tv-hint">Keine Termine</p><?php endif ?>
            <ul class="tv-plan"><?php foreach (array_slice($list, 0, 7) as $a): ?><li<?= $a['status'] === 'Erledigt' ? ' class="done"' : '' ?>><b><?= h($a['start']) ?></b><span><strong><?= h($a['title']) ?></strong><small><?= h(appointment_car($a)) ?></small></span></li><?php endforeach ?></ul><?php if ($more > 0): ?><p class="tv-hint">und <?= $more ?> weitere</p><?php endif ?></section><?php endif ?>
    </div>
<?php }

function tv_origin(string $url): string
{
    return wa_origin() . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/' . $url;
}

/* ---------- Aufrufe des Fernsehers, ohne Sitzung ---------- */

function page_tv(): void
{
    if (get('befehl') === '1') {
        device_poll();
        return;
    }
    if (get('update') !== '') {
        device_update();
        return;
    }
    $token = $_COOKIE[tv_cookie()] ?? '';
    $token = is_string($token) && preg_match('/^[0-9a-f]{64}$/', $token) ? $token : '';
    $found = $token !== '' ? val('SELECT id FROM screens WHERE token_hash = ?', [hash('sha256', $token)]) : false;
    $s = $found ? screen((int) $found) : null;

    if (get('bild') !== '') {
        $img = $s ? row('SELECT data FROM screen_images WHERE screen_id = ? AND name = ?', [$s['id'], get('bild')]) : null;
        if (!$img) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/jpeg');
        echo $img['data'];
        return;
    }
    if (get('foto') !== '') {
        $file = photo_dir() . '/' . ($s['photo'] ?? '');
        if (!$s || $s['photo'] === '' || !hash_equals($s['photo'], get('foto')) || !is_file($file)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        return;
    }

    if ($s) {
        if ($s['last_seen'] < time() - 10) {
            q('UPDATE screens SET last_seen = ? WHERE id = ?', [time(), $s['id']]);
        }
        $device = get('geraet');
        if ($device !== $s['device_hash'] && preg_match('/^[0-9a-f]{64}$/', $device)) {
            q("UPDATE screens SET device_hash = '' WHERE device_hash = ?", [$device]);
            q('UPDATE screens SET device_hash = ? WHERE id = ?', [$device, $s['id']]);
        }
        $notice = device_notice($s);
        [$kind, , $html] = $notice === null ? screen_view($s) : ['', '', '<div class="tv-pair"><h1>' . h($notice) . '</h1></div>'];
        $name = $s['name'];
    } else {
        [$token, $html] = tv_pairing($token);
        [$kind, $name] = ['', ''];
    }
    $key = substr(sha1($kind . $html), 0, 16);
    if ($s && $notice === null && get('k') === $key && ctype_digit(get('max')) && (int) get('max') < 1000 && (int) get('max') !== (int) $s['pages']) {
        // Wie viele Seiten auf den Bildschirm passen, weiß nur der Fernseher selbst
        q('UPDATE screens SET pages = ?, pos = MIN(pos, ?) WHERE id = ?', [(int) get('max'), (int) get('max'), $s['id']]);
        $s['pos'] = min((int) $s['pos'], (int) get('max'));
    }
    if ($token !== '') {
        setcookie(tv_cookie(), $token, ['expires' => time() + 400 * 86400, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
    }
    $look = screen_design($s ?? ['design' => '']);
    $state = ['key' => $key, 'name' => $name, 'pos' => (int) ($s['pos'] ?? 0), 'zoom' => (int) ($s['zoom'] ?? 0), 'size' => $look['size'], 'look' => "theme-{$look['theme']} accent-{$look['accent']}", 'version' => asset('tv.js') . asset('tv.css')];
    if (get('teil') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($state + (get('k') === $key ? [] : ['html' => $html]), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return;
    } ?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Fernseher</title>
    <link rel="stylesheet" href="<?= h(asset('tv.css')) ?>">
    <link rel="icon" href="assets/icon.png">
    <script src="<?= h(asset('tv.js')) ?>" defer></script>
</head>
<body class="<?= h($state['look']) ?>" data-version="<?= h($state['version']) ?>">
    <header><span><?= h(setting('shop', 'Werkstatt')) ?></span><span id="name"></span></header>
    <main id="bild"></main>
    <footer><span id="lage"></span><span id="offline" hidden>Keine Verbindung zum Server</span></footer>
</body>
</html>
<?php }

/** Kopplungscode für einen noch unbekannten Fernseher. Gibt [Geheimnis, HTML] zurück. */
function tv_pairing(string $token): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM pairings WHERE at < ?', [time() - PAIR_TTL]);
    $code = $token !== '' ? val('SELECT code FROM pairings WHERE token_hash = ?', [hash('sha256', $token)]) : false;
    if (!$code) {
        if ((int) val('SELECT COUNT(*) FROM pairings WHERE ip = ?', [$ip]) >= 10) {
            return ['', '<div class="tv-pair"><h1>Bitte warten</h1><p>Zu viele neue Bildschirme. In etwa 10 Minuten geht es von selbst weiter.</p></div>'];
        }
        $token = bin2hex(random_bytes(32)); // Immer neu: ein entferntes Gerät kommt mit dem alten Geheimnis nicht zurück
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)];
        }
        q('INSERT INTO pairings (token_hash, code, ip, at) VALUES (?, ?, ?, ?)', [hash('sha256', $token), $code, $ip, time()]);
    }
    ob_start(); ?>
    <div class="tv-pair"><div class="tv-qr"><?= qr_svg(tv_origin(url('koppeln', ['c' => $code]))) ?></div>
        <div><h1>Fernseher koppeln</h1><ol><li>Bild mit dem Handy scannen</li><li>Im Werkstattsystem anmelden</li><li>Code vergleichen und freigeben</li></ol>
            <p class="tv-code"><?= h(substr($code, 0, 4) . '-' . substr($code, 4)) ?></p><p class="tv-hint">Oder im Menü unter „Fernseher“ den Code eingeben</p></div></div>
    <?php return [$token, ob_get_clean()];
}

/* ---------- Seiten für Mitarbeiter ---------- */

function page_koppeln(): void
{
    $code = preg_replace('/[^A-Z0-9]/', '', strtoupper(get('c')));
    $p = $code !== '' ? row('SELECT * FROM pairings WHERE code = ? AND at >= ?', [$code, time() - PAIR_TTL]) : null;
    if (!$p) {
        flash('Dieser Code gilt nicht oder ist abgelaufen. Bitte den aktuellen Code vom Fernseher verwenden.', 'bad');
        redirect(url('fernseher'));
    }
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = post('name');
        $err = transaction(function () use ($name, $p) {
            if ($name === '' || mb_strlen($name) > 40) {
                return 'Bitte einen Namen eingeben (höchstens 40 Zeichen).';
            }
            if (val('SELECT 1 FROM screens WHERE fold(name) = fold(?)', [$name])) {
                return 'Diesen Namen gibt es schon.';
            }
            if ((int) val('SELECT COUNT(*) FROM screens') >= 20) {
                return 'Es sind höchstens 20 Fernseher möglich.';
            }
            if (!q('DELETE FROM pairings WHERE id = ?', [$p['id']])->rowCount()) {
                return 'Dieser Code wurde gerade schon verwendet.';
            }
            q('INSERT INTO screens (name, token_hash, created_at, created_by) VALUES (?, ?, ?, ?)', [$name, $p['token_hash'], now(), current_user()['id']]);
            audit('Fernseher gekoppelt', 'fernseher', (int) db()->lastInsertId());
            return null;
        });
        if ($err === null) {
            flash('Gekoppelt. Der Fernseher wechselt gleich zum Ruhebild.');
            redirect(url('fernseher', ['id' => val('SELECT id FROM screens WHERE token_hash = ?', [$p['token_hash']])]));
        }
        http_response_code(422);
    }
    render('Fernseher koppeln', function () use ($code, $err) { ?>
        <form class="card narrow" method="post" action="<?= h(url('koppeln', ['c' => $code])) ?>"><h1>Fernseher koppeln</h1>
            <p>Geben Sie nur frei, wenn genau dieser Code gerade auf Ihrem Fernseher in der Werkstatt steht:</p>
            <p class="paircode"><?= h(substr($code, 0, 4) . '-' . substr($code, 4)) ?></p>
            <?php if ($err): ?><p class="flash bad" role="alert"><?= h($err) ?></p><?php endif ?>
            <?= csrf_field() ?>
            <label>Name des Fernsehers<input name="name" required maxlength="40" autocomplete="off" value="<?= h($_SERVER['REQUEST_METHOD'] === 'POST' ? post('name') : 'Hebebühne ' . ((int) val('SELECT COUNT(*) FROM screens') + 1)) ?>"></label>
            <button class="btn primary">Freigeben</button>
            <a class="btn" href="<?= h(url('fernseher')) ?>">Abbrechen</a>
        </form>
    <?php });
}

function page_fernseher(): void
{
    if (get_id()) {
        $s = screen(get_id()) ?? fail(404, 'Diesen Fernseher gibt es nicht mehr.');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($err = screen_action($s, post('aktion'))) {
                flash($err, 'bad');
            }
            redirect(url('fernseher', ['id' => $s['id']]));
        }
        remote_control($s);
        return;
    }
    $list = screens();
    render('Fernseher', function () use ($list) { ?>
        <h1>Fernseher</h1>
        <?php if (!$list): ?><p class="empty">Noch kein Fernseher gekoppelt.</p><?php else: ?>
            <div class="card list"><?php foreach ($list as $s): ?>
                <a class="row" href="<?= h(url('fernseher', ['id' => $s['id']])) ?>"><span class="grow"><strong><?= h($s['name']) ?></strong><br><small><?= h(screen_view($s)[1]) ?><?= device_software($s)[1] ?? false ? ' · Aktualisierung fehlgeschlagen' : '' ?></small></span>
                    <span class="tag<?= screen_online($s) ? '' : ' late' ?>"><?= screen_online($s) ? 'Verbunden' : 'Nicht verbunden' ?></span></a>
            <?php endforeach ?></div>
        <?php endif ?>
        <h2>Neuen Fernseher koppeln</h2>
        <section class="card">
            <p>Öffnen Sie auf dem Fernseher oder Raspberry Pi diese Adresse: <strong class="anywhere"><?= h(tv_origin(url('tv'))) ?></strong></p>
            <form class="add" method="get" action=""><input type="hidden" name="p" value="koppeln">
                <label>Code vom Fernseher<input name="c" required maxlength="9" class="upper" placeholder="z. B. K7PM-3XQA" autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
                <button class="btn primary">Weiter</button></form>
        </section>
        <?php if (is_admin()): ?><p class="hint">Zum Löschen den Fernseher oben antippen. Namen und Ruhezeit ändern Sie in der <a href="<?= h(url('verwaltung') . '#fernseher') ?>">Verwaltung</a>.</p><?php endif ?>
    <?php });
}

function screen_action(array $s, string $action): ?string
{
    $touch = fn (string $set, array $par) => q("UPDATE screens SET $set, changed_at = ? WHERE id = ? AND show_kind <> ''", [...$par, time(), $s['id']]);
    switch ($action) {
        case 'zeigen':
            $id = (int) post('ziel');
            if (!in_array(post('art'), TV_KINDS, true)) {
                return 'Das lässt sich nicht anzeigen.';
            }
            $r = find_or_404(post('art'), $id);
            screen_show($s, post('art'), $id, '', post('art') === 'reset' ? max(0, steps_count($r['steps']) - 1) : -1);
            return null;
        case 'aus':
            screen_show($s);
            return null;
        case 'vor': // pages = -1: Seitenzahl noch nicht gemeldet
            $touch('pos = CASE WHEN pages < 0 THEN pos + 1 ELSE MIN(pos + 1, pages) END', []);
            return null;
        case 'zurueck':
            $touch('pos = MAX(pos - 1, 0)', []);
            return null;
        case 'groesser':
        case 'kleiner':
            $touch('zoom = MAX(-2, MIN(4, zoom + ?))', [$action === 'groesser' ? 1 : -1]);
            return null;
        case 'haken':
            $a = screen_appointment($s['show_kind'], (int) $s['show_id']);
            $touch('pos = pos', []);
            return $a ? checklist_action('haken', (int) $a['id']) : 'Die Checkliste wird nicht mehr angezeigt.';
        case 'foto':
            return screen_photo($s);
        case 'neustart':
        case 'ausschalten':
            if (!device_ready($s)) {
                return 'Das Gerät meldet sich gerade nicht und kann deshalb nicht gesteuert werden.';
            }
            if (strtotime($s['created_at']) > time() - 60) { // Der Browser speichert die Kopplung erst nach etwa 30 Sekunden
                return 'Dieser Bildschirm wurde gerade erst gekoppelt. Bitte noch eine Minute warten.';
            }
            q('UPDATE screens SET command = ?, command_at = ?, command_sent = 0 WHERE id = ?', [$action, time(), $s['id']]);
            audit($action === 'neustart' ? 'Neu gestartet' : 'Ausgeschaltet', 'fernseher', (int) $s['id']);
            flash($action === 'neustart' ? 'Das Gerät startet neu. Das dauert ein bis zwei Minuten.' : 'Das Gerät wird ausgeschaltet. Bitte erst nach etwa 20 Sekunden vom Strom trennen.');
            return null;
    }
    return 'Unbekannte Aktion.';
}

/** Prüft ein im Browser verkleinertes Foto. Gibt [Datei, Fehler] zurück. */
function uploaded_photo(): array
{
    $f = $_FILES['foto'] ?? null;
    if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > PHOTO_MAX) {
        return ['', 'Das Foto konnte nicht übertragen werden.'];
    }
    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 4000 || $info[1] > 4000) {
        return ['', 'Dieses Bildformat wird nicht unterstützt.'];
    }
    return [$f['tmp_name'], null];
}

/** Zeigt ein Foto. Es liegt nur auf dem Server, solange der Fernseher es zeigt. */
function screen_photo(array $s): ?string
{
    [$file, $err] = uploaded_photo();
    if ($err !== null) {
        return $err;
    }
    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!move_uploaded_file($file, photo_dir() . "/$name")) {
        return 'Das Foto konnte nicht gespeichert werden.';
    }
    screen_show($s, 'foto', null, $name);
    return null;
}

function remote_control(array $s): void
{
    [$kind, $title] = screen_view($s);
    $url = url('fernseher', ['id' => $s['id']]);
    $a = $kind !== '' ? screen_appointment($kind, (int) $s['show_id']) : null;
    $items = $a ? checklist((int) $a['id']) : [];
    $today = rows(APPOINTMENT_SQL . " WHERE a.date = ? AND a.status <> 'Abgesagt' ORDER BY a.status = 'Erledigt', a.start, a.id", [date('Y-m-d')]);
    $pages = (int) $s['pages'];
    $where = match (true) {
        $kind === '' || $pages < 1 => '',
        $kind === 'reset' => 'Schritt ' . ($s['pos'] + 1) . ' von ' . ($pages + 1),
        default => 'Seite ' . ($s['pos'] + 1) . ' von ' . ($pages + 1),
    };
    render($s['name'], function () use ($s, $kind, $title, $url, $items, $today, $pages, $where) {
        crumbs(['Fernseher' => url('fernseher'), $s['name'] => null]); ?>
        <div id="fern" data-remote>
            <div class="head"><h1><?= h($s['name']) ?></h1><span class="tag<?= screen_online($s) ? '' : ' late' ?>"><?= screen_online($s) ? 'Verbunden' : 'Nicht verbunden' ?></span></div>
            <?php if (!screen_online($s)): ?><p class="flash warn"><?= h(match (true) {
                $s['command_sent'] && $s['command'] === 'ausschalten' && $s['last_seen'] < $s['command_at'] + 60 => 'Das Gerät wurde ausgeschaltet. Zum Einschalten kurz vom Strom trennen und wieder anschließen.',
                $s['command_sent'] && $s['command'] === 'neustart' && $s['command_at'] > time() - 180 => 'Das Gerät startet gerade neu.',
                default => 'Der Fernseher meldet sich gerade nicht. Ist er eingeschaltet und mit dem Internet verbunden?',
            }) ?></p><?php endif ?>
            <section class="card remote">
                <p class="now"<?= $kind !== '' && $pages < 0 ? ' data-wait' : '' ?>><small>Auf dem Bildschirm</small><strong><?= h($title) ?></strong><?php if ($where): ?><span><?= h($where) ?></span><?php endif ?></p>
                <form method="post" action="<?= h($url) ?>"><?= csrf_field() ?>
                    <button class="btn big" name="aktion" value="zurueck"<?= $kind === '' || $s['pos'] < 1 ? ' disabled' : '' ?>>‹ Zurück</button>
                    <button class="btn big primary" name="aktion" value="vor"<?= $kind === '' || ($pages >= 0 && $s['pos'] >= $pages) ? ' disabled' : '' ?>>Weiter ›</button>
                    <button class="btn" name="aktion" value="kleiner"<?= $kind === '' || $s['zoom'] <= -2 ? ' disabled' : '' ?>>Kleiner</button>
                    <button class="btn" name="aktion" value="groesser"<?= $kind === '' || $s['zoom'] >= 4 ? ' disabled' : '' ?>>Größer</button>
                    <button class="btn wide" name="aktion" value="aus"<?= $kind === '' ? ' disabled' : '' ?>>Ausblenden</button>
                </form>
            </section>
            <p class="hint"><a href="#geraet">Gerät neu starten oder ausschalten</a></p>
            <?php if ($items): ?><h2>Checkliste</h2><?php checklist_ticks($items, $url, false); endif ?>
        </div>
        <h2>Foto zeigen</h2>
        <form class="card" method="post" action="<?= h($url) ?>" enctype="multipart/form-data" data-photo><?= csrf_field() ?><input type="hidden" name="aktion" value="foto">
            <label class="btn filebtn">Foto aufnehmen oder auswählen<input type="file" accept="image/*"></label>
            <p class="error" role="alert" hidden></p>
            <p class="hint">Das Foto wird beim Ausblenden vom Server gelöscht und nicht beim Fahrzeug gespeichert. Bitte keine Personen oder Papiere fotografieren.</p></form>
        <h2>Anderes zeigen</h2>
        <div class="card list">
            <?php foreach ($today as $t): ?><div class="row"><span class="grow"><strong><?= h("{$t['start']} {$t['title']}") ?></strong><br><small><?= h(implode(' · ', array_filter([appointment_car($t), $t['plate']]))) ?></small></span>
                <form method="post" action="<?= h($url) ?>"><?= csrf_field() ?><input type="hidden" name="art" value="termin"><input type="hidden" name="ziel" value="<?= (int) $t['id'] ?>"><button class="btn" name="aktion" value="zeigen" aria-label="Zeigen: <?= h($t['title']) ?>">Zeigen</button></form></div><?php endforeach ?>
            <?php foreach (['kunden' => 'Fahrzeug suchen', 'resets' => 'Service-Reset suchen', 'tipps' => 'Tipps & Tricks suchen'] as $p => $label): ?><a class="row" href="<?= h(url($p)) ?>"><span class="grow"><?= h($label) ?></span><span aria-hidden="true">›</span></a><?php endforeach ?>
        </div>
        <h2>Bildschirm</h2>
        <div class="buttons"><a class="btn" href="<?= h(url('fernseherdesign', ['id' => $s['id']])) ?>">Design anpassen</a>
            <?php if (is_admin()): ?><a class="btn danger" href="<?= h(url('fernseherweg', ['id' => $s['id']])) ?>">Bildschirm löschen</a><?php endif ?></div>
        <h2 id="geraet">Gerät neu starten oder ausschalten</h2>
        <?php if (device_ready($s)): ?>
            <div class="card list power"><?php foreach ([
                'neustart' => ['Neu starten', 'Der Bildschirm ist dabei ein bis zwei Minuten nicht benutzbar.', 'btn primary'],
                'ausschalten' => ['Ausschalten', 'Danach lässt sich das Gerät nur vor Ort wieder einschalten: kurz vom Strom trennen und wieder anschließen.', 'btn danger solid'],
            ] as $action => [$label, $info, $class]): ?>
                <details class="row-details"><summary><span class="grow"><strong><?= $label ?></strong></span></summary><p><?= $info ?></p>
                    <form method="post" action="<?= h($url) ?>"><?= csrf_field() ?><button class="<?= $class ?>" name="aktion" value="<?= $action ?>">Jetzt <?= $action === 'neustart' ? 'neu starten' : 'ausschalten' ?></button></form></details>
            <?php endforeach ?></div>
        <?php else: ?><div class="card"><?php if (!screen_online($s)): ?><p>Das geht wieder, sobald der Fernseher verbunden ist.</p>
            <?php elseif ($s['device_hash'] === ''): ?><p>Auf diesem Gerät ist die Steuerung noch nicht eingerichtet. Bei einem Raspberry Pi einmal das aktuelle Skript <strong>einrichten.sh</strong> auf die SD-Karte kopieren, diesen Befehl ausführen und neu starten:</p><p class="anywhere"><code>sudo bash /boot/firmware/einrichten.sh <?= h(wa_origin()) ?></code></p>
            <?php else: ?><p>Die Steuerung auf dem Gerät meldet sich gerade nicht. Bitte eine Minute warten. Hilft das nicht, den Raspberry Pi kurz vom Strom trennen.</p><?php endif ?></div><?php endif ?>
        <?php if ($s['device_hash'] !== ''): $soft = device_software($s); ?>
            <h2>Software auf dem Gerät</h2>
            <div class="card software"><?php if ($soft): ?><p<?= $soft[1] ? ' class="flash warn"' : '' ?>><?= h($soft[0]) ?></p><p class="hint">Das Gerät hält sich selbst aktuell und startet dafür kurz neu. Zuletzt nachgesehen: <?= date('d.m.Y H:i', (int) val('SELECT at FROM screen_software WHERE screen_id = ?', [$s['id']])) ?> Uhr</p>
                <?php else: ?><p>Dieses Gerät aktualisiert sich noch nicht selbst. Dafür ein letztes Mal das aktuelle Skript <strong>einrichten.sh</strong> auf die SD-Karte kopieren, diesen Befehl ausführen und neu starten:</p><p class="anywhere"><code>sudo bash /boot/firmware/einrichten.sh <?= h(wa_origin()) ?></code></p><p class="hint">Gerade erledigt? Nach etwa fünf Minuten steht hier die Version.</p><?php endif ?></div>
        <?php endif ?>
    <?php });
}

function page_fernseherweg(): void
{
    require_admin();
    $s = screen(get_id()) ?? fail(404, 'Diesen Fernseher gibt es nicht mehr.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        delete_screen($s);
        audit('Gelöscht', 'fernseher', (int) $s['id']);
        flash("„{$s['name']}“ wurde gelöscht.");
        redirect(url('fernseher'));
    }
    render('Bildschirm löschen', function () use ($s) { ?>
        <div class="card narrow"><h1>Bildschirm löschen?</h1>
            <p><strong><?= h($s['name']) ?></strong> verliert sofort den Zugang, auch sein Design wird gelöscht. Termine und Checklisten bleiben erhalten.</p>
            <p>Ist das Gerät noch eingeschaltet, zeigt es danach wieder einen Code zum Koppeln.</p>
            <form method="post" action="<?= h(url('fernseherweg', ['id' => $s['id']])) ?>" class="buttons"><?= csrf_field() ?>
                <button class="btn danger solid">Endgültig löschen</button><a class="btn" href="<?= h(url('fernseher', ['id' => $s['id']])) ?>">Abbrechen</a></form></div>
    <?php });
}

/** Einstellungen in der Verwaltung. */
function screens_admin(): void
{
    $list = rows('SELECT * FROM screens ORDER BY fold(name), id'); ?>
    <h2 id="fernseher">Fernseher</h2>
    <?php if (!$list): ?><p class="empty">Noch kein Fernseher gekoppelt. <a href="<?= h(url('fernseher')) ?>">Fernseher koppeln</a></p><?php return; endif ?>
    <div class="card list"><?php foreach ($list as $s): ?>
        <details class="row-details"><summary><span class="grow"><strong><?= h($s['name']) ?></strong></span><small><?= $s['last_seen'] ? 'zuletzt verbunden ' . h(date('d.m.Y H:i', (int) $s['last_seen'])) : 'noch nie verbunden' ?></small></summary>
            <form method="post" action="<?= h(url('verwaltung')) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <label>Name<input name="name" required maxlength="40" value="<?= h($s['name']) ?>"></label>
                <label>Zurück zum Ruhebild nach<select name="idle_min"><?php foreach (TV_IDLE as $min => $label): ?><option value="<?= $min ?>"<?= (int) $s['idle_min'] === $min ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></label>
                <label>Tagesplan im Ruhebild<select name="plan"><option value="1">Anzeigen, ohne Kundennamen</option><option value="0"<?= $s['plan'] ? '' : ' selected' ?>>Nicht anzeigen</option></select></label>
                <div class="buttons wide"><button class="btn primary" name="aktion" value="fernseher">Speichern</button><a class="btn" href="<?= h(url('fernseherdesign', ['id' => $s['id']])) ?>">Design</a><a class="btn danger" href="<?= h(url('fernseherweg', ['id' => $s['id']])) ?>">Löschen</a></div>
            </form></details>
    <?php endforeach ?></div>
<?php }

function screens_admin_action(): ?string
{
    $s = row('SELECT * FROM screens WHERE id = ?', [(int) post('id')]);
    if (!$s) {
        return 'Diesen Fernseher gibt es nicht mehr.';
    }
    $name = post('name');
    $error = match (true) {
        $name === '' || mb_strlen($name) > 40 => 'Bitte einen Namen eingeben (höchstens 40 Zeichen).',
        (bool) val('SELECT 1 FROM screens WHERE fold(name) = fold(?) AND id <> ?', [$name, $s['id']]) => 'Diesen Namen gibt es schon.',
        !isset(TV_IDLE[(int) post('idle_min')]) => 'Bitte eine Zeit aus der Liste wählen.',
        default => null,
    };
    if ($error === null) {
        q('UPDATE screens SET name = ?, idle_min = ?, plan = ? WHERE id = ?', [$name, (int) post('idle_min'), post('plan') === '1' ? 1 : 0, $s['id']]);
        audit('Geändert', 'fernseher', (int) $s['id']);
    }
    return $error;
}
