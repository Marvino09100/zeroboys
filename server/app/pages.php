<?php
declare(strict_types=1);

function actions(string $typ, array $r): void
{ ?>
    <a class="btn" href="<?= h(url('formular', ['typ' => $typ, 'id' => $r['id']])) ?>">Bearbeiten</a>
    <?php if (can_manage()): ?><a class="btn danger" href="<?= h(url('loeschen', ['typ' => $typ, 'id' => $r['id']])) ?>">Löschen</a><?php endif;
}

/* ---------- Start ---------- */

function page_start(): void
{
    $due = due_vehicles(50);
    $today = rows(APPOINTMENT_SQL . " WHERE a.date = ? AND a.status <> 'Abgesagt' ORDER BY a.start, a.id", [date('Y-m-d')]);
    $todos = open_todos();
    render('Start', function () use ($due, $today, $todos) { ?>
        <h1>Guten Tag, <?= h(current_user()['name']) ?></h1>
        <form class="search big" method="get" action="" role="search">
            <input type="hidden" name="p" value="kunden">
            <input type="search" name="q" placeholder="Kunde suchen: Name, Kennzeichen, Hersteller …" aria-label="Kunde suchen" data-focus autocomplete="off" maxlength="200" enterkeyhint="search" autocapitalize="none">
            <button class="btn primary">Suchen</button>
        </form>
        <div class="tiles">
            <?php foreach ([
                ['kunden', 'Kunden', 'Fahrzeuge und Reparaturhistorie', 'kunde', 'Neuer Kunde', 'customers'],
                ['resets', 'Service-Reset', 'Anleitungen zum Zurücksetzen', 'reset', 'Neuer Eintrag', 'resets'],
                ['tipps', 'Tipps & Tricks', 'Wissen aus der Werkstatt', 'tipp', 'Neuer Eintrag', 'tips'],
            ] as [$p, $title, $sub, $typ, $new, $table]): ?>
                <section class="card tile">
                    <h2><a href="<?= h(url($p)) ?>"><?= h($title) ?></a></h2>
                    <p><?= h($sub) ?></p>
                    <p class="count"><?= (int) val("SELECT COUNT(*) FROM $table") ?> <small>Einträge</small></p>
                    <a class="btn" href="<?= h(url('formular', ['typ' => $typ])) ?>">+ <?= h($new) ?></a>
                </section>
            <?php endforeach ?>
        </div>
        <div class="head"><h2>Termine heute</h2><a class="btn" href="<?= h(url('termine')) ?>">Kalender</a><a class="btn primary" href="<?= h(url('formular', ['typ' => 'termin'])) ?>">+ Neuer Termin</a></div>
        <?php $today ? appointment_list($today, false) : print('<p class="empty">Heute sind keine Termine eingetragen.</p>') ?>
        <div class="head"><h2>Vorgemerkt</h2><a class="btn" href="<?= h(url('vormerkungen')) ?>">Alle<?= count($todos) > 6 ? ' ' . count($todos) : '' ?> anzeigen</a><a class="btn primary" href="<?= h(url('formular', ['typ' => 'vormerkung'])) ?>">+ Vormerken</a></div>
        <?php $todos ? todo_list(array_slice($todos, 0, 6)) : print('<p class="empty">Nichts vorgemerkt. Hier ist Platz für Arbeiten, die noch keinen Termin haben.</p>') ?>
        <div class="head"><h2>Demnächst fällig</h2><?php if ($due): ?><a class="btn" href="<?= h(url('erinnerungen')) ?>">Kunden erinnern</a><?php endif ?></div>
        <?php if (!$due): ?>
            <p class="empty">Keine HU und kein Service in den nächsten Wochen fällig.</p>
        <?php else: ?>
            <div class="card list">
                <?php foreach ($due as $v): ?>
                    <a class="row" href="<?= h(url('fahrzeug', ['id' => $v['id']])) ?>">
                        <span class="grow"><strong><?= h("{$v['make']} {$v['model']}") ?></strong><br><small><?= h(customer_name($v)) ?></small></span>
                        <?= plate($v['plate']) ?>
                        <span class="tags">
                            <?php due_tags($v) ?>
                        </span>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endif;
    }, 'start');
}

/* ---------- Kunden ---------- */

/** Suchbedingung für Kunden c einschließlich ihrer Fahrzeuge. Gibt [SQL, Parameter] zurück. */
function customer_search(string $q): array
{
    $cust = "c.first_name || ' ' || c.last_name || ' ' || c.company || ' ' || c.street || ' ' || c.zip || ' ' || c.city || ' ' || c.email || ' ' || c.phone || ' ' || c.mobile || ' K' || c.id";
    $veh = "v.make || ' ' || v.model || ' ' || v.plate || ' ' || v.vin";
    [$where, $par] = search_where("$cust || ' ' || COALESCE((SELECT group_concat($veh, ' ') FROM vehicles v WHERE v.customer_id = c.id), '')", $q);
    // Kennzeichen, FIN und Telefonnummern unabhängig von Leerzeichen und Strichen finden.
    $c = compact_text($q);
    if (strlen($c) >= 3) {
        $where = "($where) OR EXISTS (SELECT 1 FROM vehicles v WHERE v.customer_id = c.id AND (compact(v.plate) LIKE ? OR compact(v.vin) LIKE ?))
            OR compact(c.phone) LIKE ? OR compact(c.mobile) LIKE ?";
        array_push($par, "%$c%", "%$c%", "%$c%", "%$c%");
    }
    return ["($where)", $par];
}

function page_kunden(): void
{
    $q = mb_substr(get('q'), 0, 200);
    [$where, $par] = customer_search($q);
    $total = (int) val("SELECT COUNT(*) FROM customers c WHERE $where", $par);
    $list = rows("SELECT c.* FROM customers c WHERE $where
        ORDER BY fold(CASE WHEN c.last_name <> '' THEN c.last_name ELSE c.company END), fold(c.first_name), c.id
        LIMIT " . PER_PAGE . ' OFFSET ' . (page_nr() - 1) * PER_PAGE, $par);
    $cars = [];
    if ($list) {
        $ids = array_column($list, 'id');
        foreach (rows('SELECT * FROM vehicles WHERE customer_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id', $ids) as $v) {
            $cars[$v['customer_id']][] = $v;
        }
    }
    render('Kunden', function () use ($q, $list, $cars, $total) { ?>
        <div class="head"><h1>Kunden</h1><a class="btn primary" href="<?= h(url('formular', ['typ' => 'kunde'])) ?>">+ Neuer Kunde</a></div>
        <?php search_box('kunden', $q, 'Name, Kennzeichen, Hersteller, FIN, Telefon …') ?>
        <div id="treffer">
            <?php if (!$list): ?>
                <p class="empty"><?= $q === '' ? 'Noch keine Kunden erfasst. Legen Sie mit „Neuer Kunde“ den ersten an.' : 'Kein Kunde gefunden. Versuchen Sie weniger oder andere Suchwörter.' ?></p>
            <?php else: ?>
                <p class="meta"><?= $total === 1 ? '1 Kunde' : "$total Kunden" ?></p>
                <div class="card list">
                    <?php foreach ($list as $c): ?>
                        <a class="row" href="<?= h(url('kunde', ['id' => $c['id']])) ?>">
                            <span class="grow"><strong><?= h(customer_name($c)) ?></strong><br><small><?= h(implode(' · ', array_filter([trim("{$c['zip']} {$c['city']}"), $c['mobile'] ?: $c['phone']]))) ?></small></span>
                            <span class="cars">
                                <?php foreach (array_slice($cars[$c['id']] ?? [], 0, 3) as $v): ?>
                                    <span class="car"><?= h("{$v['make']} {$v['model']}") ?> <?= plate($v['plate']) ?></span>
                                <?php endforeach ?>
                                <?php if (count($cars[$c['id']] ?? []) > 3): ?><small>+ <?= count($cars[$c['id']]) - 3 ?> weitere</small><?php endif ?>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
                <?php pager('kunden', ['q' => $q], $total) ?>
            <?php endif ?>
        </div>
    <?php }, 'kunden');
}

function find_or_404(string $typ, int $id): array
{
    return row('SELECT * FROM ' . entity($typ)['table'] . ' WHERE id = ?', [$id]) ?? fail(404, 'Dieser Eintrag existiert nicht oder wurde gelöscht.');
}

function history_list(array $entries, bool $withCar): void
{
    foreach ($entries as $e): ?>
        <article class="card entry">
            <header>
                <span class="tag"><?= h($e['kind']) ?></span>
                <strong class="grow"><?= h($e['title']) ?></strong>
                <span><?= h(de_date($e['date'])) ?><?= $e['km'] !== null ? ' · ' . h(de_km($e['km'])) : '' ?></span>
            </header>
            <?php if ($withCar): ?><p class="meta"><a href="<?= h(url('fahrzeug', ['id' => $e['vehicle_id']])) ?>"><?= h("{$e['make']} {$e['model']}") ?></a> <?= plate($e['plate']) ?></p><?php endif ?>
            <?php if ($e['description'] !== ''): ?><p><?= text($e['description']) ?></p><?php endif ?>
            <?php if ($e['parts'] !== ''): ?><p><b>Teile:</b><br><?= text($e['parts']) ?></p><?php endif ?>
            <?php $next = implode(' oder ', array_filter([de_date($e['next_date']), $e['next_km'] !== null ? 'bei ' . de_km($e['next_km']) : ''])) ?>
            <?php if ($next): ?><p><b>Nächster Service:</b> <?= h($next) ?></p><?php endif ?>
            <footer><span class="meta grow">Erfasst von <?= h($e['author'] ?? '–') ?></span><?php actions('eintrag', $e) ?></footer>
        </article>
    <?php endforeach;
}

const HISTORY_SQL = 'SELECT h.*, v.make, v.model, v.plate, u.name AS author FROM history h
    JOIN vehicles v ON v.id = h.vehicle_id LEFT JOIN users u ON u.id = h.created_by';

function page_kunde(): void
{
    $c = find_or_404('kunde', get_id());
    $cars = rows('SELECT v.*, (SELECT MAX(date) FROM history WHERE vehicle_id = v.id) AS last FROM vehicles v WHERE customer_id = ? ORDER BY id DESC', [$c['id']]);
    $hist = rows(HISTORY_SQL . ' WHERE v.customer_id = ? ORDER BY h.date DESC, h.id DESC', [$c['id']]);
    render(customer_name($c), function () use ($c, $cars, $hist) {
        crumbs(['Kunden' => url('kunden'), customer_name($c) => null]); ?>
        <div class="head"><h1><?= h(customer_name($c)) ?></h1>
            <button class="btn" type="button" data-print>Drucken</button>
            <?php if (can_manage()): ?><a class="btn" href="<?= h(url('datenauskunft', ['id' => $c['id']])) ?>">Datenauskunft</a><?php endif ?>
            <?php actions('kunde', $c) ?>
        </div>
        <section class="card">
            <?php details([
                'Kundennummer' => 'K' . $c['id'],
                'Anrede' => h($c['salutation']),
                'Adresse' => text(trim("{$c['street']}\n" . trim("{$c['zip']} {$c['city']}"))),
                'Telefon' => $c['phone'] !== '' ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $c['phone'])) . '">' . h($c['phone']) . '</a>' : '',
                'Mobil' => $c['mobile'] !== '' ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $c['mobile'])) . '">' . h($c['mobile']) . '</a>' : '',
                'E-Mail' => $c['email'] !== '' ? '<a href="mailto:' . h($c['email']) . '">' . h($c['email']) . '</a>' : '',
                'Notizen' => text($c['notes']),
                'Datenschutzhinweise' => $c['privacy_date'] !== '' ? 'erhalten am ' . h(de_date($c['privacy_date'])) : '<span class="tag soon">noch nicht übergeben</span> <a href="' . h(url('dokument', ['d' => 'kundeninfo'])) . '">Öffnen</a>',
                'Erinnerungen' => $c['consent_date'] !== '' ? 'erlaubt per ' . h($c['consent_ways']) . ' seit ' . h(de_date($c['consent_date'])) : 'keine Einwilligung',
            ]); ?>
        </section>
        <div class="head"><h2>Termine</h2><a class="btn" href="<?= h(url('formular', ['typ' => 'vormerkung', 'kunde' => $c['id']])) ?>">+ Vormerken</a><a class="btn" href="<?= h(url('formular', ['typ' => 'termin', 'kunde' => $c['id']])) ?>">+ Neuer Termin</a></div>
        <?php ($up = upcoming('customer_id', (int) $c['id'])) ? appointment_list($up, true) : print('<p class="empty">Kein Termin geplant.</p>') ?>
        <?php if ($todo = open_todos('customer_id', (int) $c['id'])): ?><h3>Vorgemerkt, noch ohne Termin</h3><?php todo_list($todo); endif ?>
        <div class="head"><h2>Fahrzeuge</h2><a class="btn primary" href="<?= h(url('formular', ['typ' => 'fahrzeug', 'zu' => $c['id']])) ?>">+ Neues Auto</a></div>
        <?php if (!$cars): ?><p class="empty">Noch kein Fahrzeug erfasst. Legen Sie mit „Neues Auto“ das erste an.</p>
        <?php else: ?><div class="card list">
            <?php foreach ($cars as $v): ?>
                <a class="row" href="<?= h(url('fahrzeug', ['id' => $v['id']])) ?>">
                    <span class="grow"><strong><?= h("{$v['make']} {$v['model']}") ?></strong><br><small><?= h(implode(' · ', array_filter([$v['engine'], de_km($v['km']), $v['last'] ? 'zuletzt hier am ' . de_date($v['last']) : '']))) ?></small></span>
                    <?= plate($v['plate']) ?>
                </a>
            <?php endforeach ?></div>
        <?php endif ?>
        <h2>Service- und Reparaturhistorie</h2>
        <?php if (!$hist): ?><p class="empty">Noch keine Einträge. Öffnen Sie ein Fahrzeug, um Service oder Reparatur einzutragen.</p><?php endif;
        history_list($hist, true);
        echo meta_line($c);
    }, 'kunden');
}

function page_fahrzeug(): void
{
    $v = find_or_404('fahrzeug', get_id());
    $c = find_or_404('kunde', (int) $v['customer_id']);
    $hist = rows(HISTORY_SQL . ' WHERE h.vehicle_id = ? ORDER BY h.date DESC, h.id DESC', [$v['id']]);
    $nr = (int) val('SELECT COUNT(*) FROM resets WHERE fold(make) = fold(?)', [$v['make']]);
    $nt = (int) val('SELECT COUNT(*) FROM tips WHERE fold(make) = fold(?)', [$v['make']]);
    render("{$v['make']} {$v['model']}", function () use ($v, $c, $hist, $nr, $nt) {
        crumbs(['Kunden' => url('kunden'), customer_name($c) => url('kunde', ['id' => $c['id']]), "{$v['make']} {$v['model']}" => null]); ?>
        <div class="head"><h1><?= h("{$v['make']} {$v['model']}") ?> <?= plate($v['plate']) ?></h1>
            <button class="btn" type="button" data-print>Drucken</button>
            <?php cast_button('fahrzeug', (int) $v['id']); actions('fahrzeug', $v) ?>
        </div>
        <section class="card">
            <?php details([
                'Halter' => '<a href="' . h(url('kunde', ['id' => $c['id']])) . '">' . h(customer_name($c)) . '</a>',
                'FIN' => $v['vin'] !== '' ? '<code>' . h($v['vin']) . '</code>' : '',
                'HSN / TSN' => h(trim("{$v['hsn']} / {$v['tsn']}", ' /')),
                'Erstzulassung' => h(de_date($v['first_reg'])),
                'Motor' => h($v['engine']),
                'Kraftstoff' => h($v['fuel']),
                'Kilometerstand' => h(de_km($v['km'])),
                'Nächste HU' => $v['hu'] !== '' ? h(de_date($v['hu'])) . ($v['hu'] < date('Y-m') ? ' <span class="tag late">überfällig</span>' : '') : '',
                'Notizen' => text($v['notes']),
            ]); ?>
            <?php if ($nr || $nt): ?><p class="related">Wissen zu <?= h($v['make']) ?>:
                <?php if ($nr): ?><a href="<?= h(url('resets', ['q' => $v['make']])) ?>">Service-Reset (<?= $nr ?>)</a><?php endif ?>
                <?php if ($nt): ?><a href="<?= h(url('tipps', ['q' => $v['make']])) ?>">Tipps & Tricks (<?= $nt ?>)</a><?php endif ?></p><?php endif ?>
        </section>
        <div class="head"><h2>Termine</h2><a class="btn" href="<?= h(url('formular', ['typ' => 'vormerkung', 'fahrzeug' => $v['id']])) ?>">+ Vormerken</a><a class="btn" href="<?= h(url('formular', ['typ' => 'termin', 'fahrzeug' => $v['id']])) ?>">+ Neuer Termin</a></div>
        <?php ($up = upcoming('vehicle_id', (int) $v['id'])) ? appointment_list($up, true) : print('<p class="empty">Kein Termin geplant.</p>') ?>
        <?php if ($todo = open_todos('vehicle_id', (int) $v['id'])): ?><h3>Vorgemerkt, noch ohne Termin</h3><?php todo_list($todo); endif ?>
        <div class="head"><h2>Service- und Reparaturhistorie</h2><a class="btn primary" href="<?= h(url('formular', ['typ' => 'eintrag', 'zu' => $v['id']])) ?>">+ Service / Reparatur eintragen</a></div>
        <?php if (!$hist): ?><p class="empty">Noch keine Einträge für dieses Fahrzeug.</p><?php endif;
        history_list($hist, false);
        echo meta_line($v);
    }, 'kunden');
}

/* ---------- Tipps und Service-Reset ---------- */

function knowledge_list(string $page, string $title, string $typ, string $expr, string $order, string $placeholder, callable $line): void
{
    $q = mb_substr(get('q'), 0, 200);
    $table = entity($typ)['table'];
    [$where, $par] = search_where($expr, $q);
    $total = (int) val("SELECT COUNT(*) FROM $table WHERE $where", $par);
    $list = rows("SELECT * FROM $table WHERE $where ORDER BY $order LIMIT " . PER_PAGE . ' OFFSET ' . (page_nr() - 1) * PER_PAGE, $par);
    render($title, function () use ($page, $title, $typ, $q, $list, $total, $placeholder, $line) { ?>
        <div class="head"><h1><?= h($title) ?></h1><a class="btn primary" href="<?= h(url('formular', ['typ' => $typ])) ?>">+ Neuer Eintrag</a></div>
        <?php search_box($page, $q, $placeholder) ?>
        <div id="treffer">
            <?php if (!$list): ?><p class="empty"><?= $q === '' ? 'Noch keine Einträge. Legen Sie mit „Neuer Eintrag“ den ersten an.' : 'Nichts gefunden. Versuchen Sie weniger oder andere Suchwörter.' ?></p>
            <?php else: ?><div class="card list">
                <?php foreach ($list as $r): [$main, $sub, $tag] = $line($r); ?>
                    <a class="row" href="<?= h(url($typ, ['id' => $r['id']])) ?>"><span class="grow"><strong><?= h($main) ?></strong><br><small><?= h($sub) ?></small></span><span class="tag"><?= h($tag) ?></span></a>
                <?php endforeach ?></div>
                <?php pager($page, ['q' => $q], $total);
            endif ?>
        </div>
    <?php }, $page);
}

function page_tipps(): void
{
    knowledge_list('tipps', 'Tipps & Tricks', 'tipp', "title || ' ' || category || ' ' || make || ' ' || model || ' ' || body", 'updated_at DESC, id DESC',
        'Stichwort, Hersteller, Modell …', fn ($r) => [$r['title'], trim("{$r['make']} {$r['model']}") ?: 'Alle Hersteller', $r['category']]);
}

function years(array $r): string
{
    return match (true) {
        $r['year_from'] !== null && $r['year_to'] !== null => "{$r['year_from']}–{$r['year_to']}",
        $r['year_from'] !== null => "ab {$r['year_from']}",
        $r['year_to'] !== null => "bis {$r['year_to']}",
        default => '',
    };
}

function page_resets(): void
{
    knowledge_list('resets', 'Service-Reset', 'reset', "make || ' ' || model || ' ' || kind || ' ' || tools || ' ' || notes", 'fold(make), fold(model), year_from, id',
        'Hersteller, Modell, Art …', fn ($r) => ["{$r['make']} {$r['model']}", implode(' · ', array_filter([years($r), $r['tools']])), $r['kind']]);
}

function page_tipp(): void
{
    $t = find_or_404('tipp', get_id());
    render($t['title'], function () use ($t) {
        crumbs(['Tipps & Tricks' => url('tipps'), $t['title'] => null]); ?>
        <div class="head"><h1><?= h($t['title']) ?></h1><button class="btn" type="button" data-print>Drucken</button><?php cast_button('tipp', (int) $t['id']); actions('tipp', $t) ?></div>
        <article class="card">
            <p><span class="tag"><?= h($t['category']) ?></span> <?= h(trim("{$t['make']} {$t['model']}") ?: 'Alle Hersteller') ?></p>
            <div class="prose guide"><?= steps_html($t['body'], false) ?></div>
        </article>
        <?= meta_line($t);
    }, 'tipps');
}

function page_reset(): void
{
    $r = find_or_404('reset', get_id());
    $title = "{$r['make']} {$r['model']}";
    render("Service-Reset $title", function () use ($r, $title) {
        crumbs(['Service-Reset' => url('resets'), $title => null]); ?>
        <div class="head"><h1><?= h($title) ?></h1><button class="btn" type="button" data-print>Drucken</button><?php cast_button('reset', (int) $r['id']); actions('reset', $r) ?></div>
        <article class="card">
            <?php details(['Reset' => h($r['kind']), 'Baujahr' => h(years($r)), 'Werkzeug / Gerät' => h($r['tools'])]) ?>
            <div class="steps guide"><?= steps_html($r['steps'], true) ?></div>
            <?php if ($r['notes'] !== ''): ?><p class="note"><b>Hinweis:</b> <?= text($r['notes']) ?></p><?php endif ?>
        </article>
        <?= meta_line($r);
    }, 'resets');
}

/* ---------- Formular für alle Arten ---------- */

function field(string $name, array $f, string $value, ?string $error): void
{
    [$label, $type, $max] = $f;
    $o = $f[3] ?? [];
    $attr = 'id="f-' . $name . '" name="' . $name . '"' . (!empty($o['required']) ? ' required' : '')
        . ($error ? ' aria-invalid="true" aria-describedby="e-' . $name . '"' : '')
        . (isset($o['ph']) ? ' placeholder="' . h($o['ph']) . '"' : '');
    echo '<div class="field' . (in_array($type, ['textarea', 'steps'], true) || !empty($o['wide']) ? ' wide' : '') . '"><label for="f-' . $name . '">' . h($label) . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    if ($type === 'textarea') {
        echo "<textarea $attr maxlength=\"$max\" rows=\"" . ($o['rows'] ?? 4) . '">' . "\n" . h($value) . '</textarea>';
    } elseif ($type === 'steps') {
        // Ohne JavaScript bleibt das Textfeld, sonst baut app.js daraus den Editor
        echo "<textarea $attr maxlength=\"$max\" rows=\"12\" data-steps=\"{$o['mode']}\">\n" . h($value) . '</textarea>'
            . '<p class="hint">Eine Zeile je ' . ($o['mode'] === 'reset' ? 'Schritt, die Nummern kommen von selbst' : 'Punkt, „1.“ davor macht einen Schritt') . '. „-“ davor macht einen Unterpunkt, „##“ einen Abschnitt, „!“ einen Warnhinweis.</p>';
    } elseif ($type === 'checks') {
        $on = contact_ways($value);
        echo '<div class="choices" role="group" aria-label="' . h($label) . '">';
        foreach ($o['options'] as $i => $opt) {
            echo '<label class="choice"><input type="checkbox" name="' . $name . '[]" value="' . h($opt) . '"' . ($i === 0 ? ' id="f-' . $name . '"' : '') . ($error && $i === 0 ? ' aria-invalid="true"' : '') . (in_array($opt, $on, true) ? ' checked' : '') . '> ' . h($opt) . '</label>';
        }
        echo '</div>';
        if ($value !== '' && !$on) {
            echo '<p class="hint">Bisher eingetragen: „' . h($value) . '“. Bitte neu ankreuzen.</p>';
        }
    } elseif ($type === 'select') {
        echo "<select $attr>";
        if (!in_array('', $o['options'], true)) {
            echo '<option value="">Bitte wählen</option>';
        }
        foreach ($o['options'] as $opt) {
            echo '<option value="' . h($opt) . '"' . ($opt === $value ? ' selected' : '') . '>' . h($opt === '' ? '–' : $opt) . '</option>';
        }
        echo '</select>';
    } else {
        $html = match ($type) {
            'number' => 'type="text" inputmode="numeric"',
            'make' => 'type="text" autocomplete="off" spellcheck="false" data-cars="' . h(asset('cars.json')) . '" data-top="' . h(json_encode(
                array_column(rows('SELECT make FROM vehicles GROUP BY make ORDER BY COUNT(*) DESC, make LIMIT 8'), 'make'), JSON_UNESCAPED_UNICODE)) . '"',
            'model' => 'type="text" autocomplete="off" spellcheck="false"',
            'plate' => 'type="text" autocomplete="off" spellcheck="false" data-plate',
            'vin' => 'type="text" autocomplete="off" spellcheck="false"',
            default => 'type="' . $type . '" autocomplete="off"',
        };
        echo "<input $attr $html" . (in_array($type, ['date', 'month'], true) ? '' : ' maxlength="' . ($type === 'number' ? $max + 2 : $max) . '"') . (!empty($o['upper']) ? ' class="upper' . ($type === 'plate' ? ' plate-input' : '') . '" autocapitalize="characters"' : '') . ' value="' . h($value) . '">';
    }
    if ($error) {
        echo '<p class="error" id="e-' . $name . '">' . h($error) . '</p>';
    } elseif (isset($o['hint'])) {
        echo '<p class="hint">' . h($o['hint']) . '</p>';
    }
    echo '</div>';
}

function page_formular(): void
{
    $typ = get('typ');
    $e = entity($typ);
    $id = get_id() ?: null;
    $rec = $id ? find_or_404($typ, $id) : null;
    $parent = null;
    if ($e['parent']) {
        $parent = find_or_404($e['parent'][1], $rec ? (int) $rec[$e['parent'][0]] : get_id('zu'));
    }
    // Termin, der mit diesem Historieneintrag erledigt ist
    $visit = $typ === 'eintrag' && !$id ? row("SELECT * FROM appointments WHERE id = ? AND vehicle_id = ? AND status = 'Geplant'", [get_id('termin'), $parent['id']]) : null;
    // Vormerkung, aus der dieser Termin entsteht
    $todo = $typ === 'termin' && !$id ? row('SELECT * FROM todos WHERE id = ? AND done_at IS NULL', [get_id('vormerkung')]) : null;
    $pick = $typ === 'termin' || $typ === 'vormerkung';
    $data = $err = [];
    $dup = null;
    $conflict = false;
    $version = (int) ($rec['version'] ?? 0);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$data, $err] = read_form($typ);
        $version = (int) post('version');
        if (!$err && !$id && post('trotzdem') !== '1') {
            $dup = find_duplicate($typ, $data);
        }
        if (!$err && !$dup) {
            $saved = save_entity($typ, $data, $id, $parent ? (int) $parent['id'] : null, $version);
            if ($saved !== null) {
                if ($visit) {
                    q("UPDATE appointments SET status = 'Erledigt', version = version + 1, updated_at = ?, updated_by = ? WHERE id = ?", [now(), current_user()['id'], $visit['id']]);
                    audit('Termin: Erledigt', 'termin', (int) $visit['id']);
                }
                if ($todo) {
                    q('UPDATE todos SET done_at = ?, appointment_id = ?, version = version + 1, updated_at = ?, updated_by = ? WHERE id = ?', [now(), $saved, now(), current_user()['id'], $todo['id']]);
                    audit('Vormerkung: Termin festgelegt', 'vormerkung', (int) $todo['id']);
                }
                flash('Gespeichert.');
                if ($typ === 'eintrag' && $data['kind'] === 'HU/AU' && $parent['hu'] <= date('Y-m', strtotime(substr($data['date'], 0, 7) . '-01 +2 months'))) {
                    flash('Bitte tragen Sie jetzt beim Fahrzeug die nächste HU ein, sonst bleibt die Erinnerung bestehen.', 'warn');
                }
                redirect($e['page'] ? url($e['page'], ['id' => $saved]) : url($e['parent'][1], ['id' => $parent['id']]));
            }
            $conflict = true;
        }
        http_response_code(422);
    } else {
        foreach ($e['fields'] as $name => $_) {
            $data[$name] = (string) ($rec[$name] ?? '');
        }
        if (!$id && $typ === 'eintrag') {
            $data['date'] = date('Y-m-d');
            if ($visit) {
                $data = array_merge($data, array_intersect_key($visit, ['kind' => 1, 'title' => 1]));
                $data['description'] = implode("\n", array_column(array_filter(checklist((int) $visit['id']), fn ($i) => $i['done_at'] !== null), 'text'));
            }
        }
        if ($pick) {
            $data = $rec ? $data + ['customer_id' => $rec['customer_id'], 'vehicle_id' => $rec['vehicle_id']] : new_appointment($data);
            if ($todo) {
                $data = array_merge($data, array_intersect_key($todo, ['customer_id' => 1, 'vehicle_id' => 1, 'guest' => 1, 'title' => 1, 'notes' => 1]));
            }
        }
    }
    $title = $id ? $e['edit'] : $e['new'];
    $back = match (true) {
        $visit !== null => url('termin', ['id' => $visit['id']]),
        $todo !== null => url('vormerkung', ['id' => $todo['id']]),
        $pick && !$id && get_id('fahrzeug') > 0 => url('fahrzeug', ['id' => get_id('fahrzeug')]),
        $pick && !$id && get_id('kunde') > 0 => url('kunde', ['id' => get_id('kunde')]),
        $id && $e['page'] => url($e['page'], ['id' => $id]),
        $parent !== null => url($e['parent'][1], ['id' => $parent['id']]),
        default => url(['kunde' => 'kunden', 'tipp' => 'tipps', 'reset' => 'resets', 'termin' => 'termine', 'vormerkung' => 'vormerkungen'][$typ]),
    };
    render($title, function () use ($typ, $e, $id, $parent, $data, $err, $dup, $conflict, $version, $title, $back, $visit, $todo, $pick) { ?>
        <h1><?= h($title) ?></h1>
        <?php if ($parent): ?><p class="context">für <strong><?= h($typ === 'fahrzeug' ? customer_name($parent) : "{$parent['make']} {$parent['model']}") ?></strong> <?= $typ === 'eintrag' ? plate($parent['plate']) : '' ?></p><?php endif ?>
        <?php if ($err): ?><p class="flash bad" role="alert">Bitte prüfen Sie die markierten Felder.</p><?php endif ?>
        <?php if ($conflict): ?><p class="flash bad" role="alert">Jemand hat diesen Eintrag inzwischen geändert. Ihre Eingaben wurden nicht gespeichert, damit nichts überschrieben wird.
            <a href="<?= h(url('formular', ['typ' => $typ, 'id' => $id])) ?>" target="_blank" rel="noopener">Aktuellen Stand in neuem Fenster öffnen</a></p><?php endif ?>
        <form class="card form" method="post" action="<?= h(url('formular', array_filter(['typ' => $typ, 'id' => $id, 'zu' => $parent && !$id ? $parent['id'] : null, 'termin' => $visit['id'] ?? null, 'vormerkung' => $todo['id'] ?? null, 'kunde' => $pick ? get_id('kunde') : 0, 'fahrzeug' => $pick ? get_id('fahrzeug') : 0]))) ?>" data-guard novalidate<?= $err || $dup || $conflict ? ' data-dirty' : '' ?>>
            <?= csrf_field() ?><input type="hidden" name="version" value="<?= $version ?>">
            <?php if ($dup): ?>
                <div class="flash warn wide" role="alert"><?= h($dup['text']) ?> <a href="<?= h($dup['url']) ?>" target="_blank" rel="noopener">Ansehen</a><br>
                    <button class="btn" name="trotzdem" value="1">Trotzdem neu anlegen</button></div>
            <?php endif ?>
            <?php if ($pick) {
                customer_picker($data);
            }
            foreach ($e['fields'] as $name => $f) {
                field($name, $f, $data[$name], $err[$name] ?? null);
            } ?>
            <div class="buttons wide save"><button class="btn primary">Speichern</button><a class="btn" href="<?= h($back) ?>" data-discard>Abbrechen</a></div>
        </form>
    <?php }, ['tipp' => 'tipps', 'reset' => 'resets', 'termin' => 'termine', 'vormerkung' => 'termine'][$typ] ?? 'kunden');
}

/** Vorbelegung für einen neuen Termin aus Kalender, Kunde, Fahrzeug oder Erinnerung. */
function new_appointment(array $data): array
{
    $v = get_id('fahrzeug') ? find_or_404('fahrzeug', get_id('fahrzeug')) : null;
    $data = array_merge($data, ['date' => valid_date(get('d')) ? get('d') : date('Y-m-d'), 'start' => '08:00', 'until' => '09:00', 'status' => 'Geplant',
        'vehicle_id' => $v['id'] ?? null, 'customer_id' => $v['customer_id'] ?? (get_id('kunde') ? find_or_404('kunde', get_id('kunde'))['id'] : null)]);
    if ($v && get('faellig') === '1' && ($due = due_vehicles(1, (int) $v['id']))) {
        $hu = array_filter($due[0]['due'], fn ($d) => str_starts_with($d['key'], 'hu'));
        $service = count($due[0]['due']) > count($hu);
        $data['title'] = implode(' und ', array_filter([$hu ? 'Hauptuntersuchung' : '', $service ? 'Service' : '']));
        $data['kind'] = $hu ? 'HU/AU' : 'Service';
    }
    return $data;
}

function page_loeschen(): void
{
    require_manager();
    $typ = get('typ');
    $e = entity($typ);
    $r = find_or_404($typ, get_id());
    $id = (int) $r['id'];
    $name = match ($typ) {
        'kunde' => customer_name($r),
        'fahrzeug' => trim("{$r['make']} {$r['model']} {$r['plate']}"),
        'reset' => "{$r['make']} {$r['model']}",
        default => $r['title'],
    };
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        transaction(function () use ($e, $typ, $id) {
            q("DELETE FROM {$e['table']} WHERE id = ?", [$id]);
            audit('Gelöscht', $typ, $id);
        });
        q('PRAGMA wal_checkpoint(TRUNCATE)')->fetchAll(); // Gelöschte Daten auch aus dem Schreibprotokoll entfernen
        flash("„{$name}“ wurde gelöscht.");
        redirect($e['parent'] ? url($e['parent'][1], ['id' => $r[$e['parent'][0]]]) : url(['kunde' => 'kunden', 'tipp' => 'tipps', 'reset' => 'resets', 'termin' => 'termine', 'vormerkung' => 'vormerkungen'][$typ]));
    }
    $also = match ($typ) {
        'kunde' => sprintf('Dabei werden auch %d Fahrzeug(e) und %d Historieneinträge sowie %d Termin(e) und %d Vormerkung(en) gelöscht.', val('SELECT COUNT(*) FROM vehicles WHERE customer_id = ?', [$id]), val('SELECT COUNT(*) FROM history h JOIN vehicles v ON v.id = h.vehicle_id WHERE v.customer_id = ?', [$id]), val('SELECT COUNT(*) FROM appointments WHERE customer_id = ?', [$id]), val('SELECT COUNT(*) FROM todos WHERE customer_id = ?', [$id])),
        'fahrzeug' => sprintf('Dabei werden auch %d Historieneinträge gelöscht.', val('SELECT COUNT(*) FROM history WHERE vehicle_id = ?', [$id])),
        default => '',
    };
    $back = url($e['page'] ?? 'fahrzeug', ['id' => $e['page'] ? $id : $r['vehicle_id']]);
    render('Löschen', function () use ($name, $also, $typ, $id, $back) { ?>
        <div class="card narrow"><h1>Wirklich löschen?</h1>
            <p><strong><?= h($name) ?></strong> wird endgültig gelöscht. <?= h($also) ?></p>
            <?php if ($typ === 'kunde'): ?>
                <p>Prüfen Sie vorher, ob Aufbewahrungsfristen gelten (z. B. für Rechnungen). In den automatischen Backups sind die Daten noch höchstens 30 Tage enthalten.</p>
                <p><a href="<?= h(url('datenauskunft', ['id' => $id])) ?>">Vorher alle Daten des Kunden als Datei sichern</a></p>
            <?php endif ?>
            <?php if ($typ === 'termin'): ?><p>Hat der Kunde abgesagt? Dann genügt „Termin absagen“, der Termin bleibt nachvollziehbar.</p><?php endif ?>
            <form method="post" action="<?= h(url('loeschen', ['typ' => $typ, 'id' => $id])) ?>" class="buttons"><?= csrf_field() ?>
                <button class="btn danger solid">Endgültig löschen</button><a class="btn" href="<?= h($back) ?>">Abbrechen</a></form>
        </div>
    <?php }, 'kunden');
}

/** Alle gespeicherten Daten eines Kunden, für Auskunftsanfragen nach Art. 15 DSGVO. */
function page_datenauskunft(): void
{
    require_manager();
    $c = find_or_404('kunde', get_id());
    $label = function (string $typ, array $r): array {
        $out = [];
        foreach (entity($typ)['fields'] as $k => $f) {
            $out[$f[0]] = $r[$k];
        }
        return $out + ['Angelegt am' => $r['created_at'], 'Zuletzt geändert am' => $r['updated_at']];
    };
    $out = ['Kundennummer' => 'K' . $c['id']] + $label('kunde', $c) + ['Fahrzeuge' => []];
    foreach (rows('SELECT * FROM vehicles WHERE customer_id = ? ORDER BY id', [$c['id']]) as $v) {
        $out['Fahrzeuge'][] = $label('fahrzeug', $v) + ['Historie' => array_map(fn ($e) => $label('eintrag', $e), rows('SELECT * FROM history WHERE vehicle_id = ? ORDER BY date, id', [$v['id']])),
            'Erinnerungen' => array_map(fn ($r) => ['Am' => $r['at'], 'Per' => $r['way'], 'Fälligkeit' => $r['due']], rows('SELECT * FROM reminders WHERE vehicle_id = ? ORDER BY at', [$v['id']]))];
    }
    $out['Termine'] = array_map(fn ($a) => $label('termin', $a) + ['Checkliste' => array_map(fn ($i) => ['Punkt' => $i['text'], 'Erledigt am' => $i['done_at'] ?? ''], checklist((int) $a['id']))], rows('SELECT * FROM appointments WHERE customer_id = ? ORDER BY date, start', [$c['id']]));
    $out['Vormerkungen'] = array_map(fn ($t) => $label('vormerkung', $t) + ['Erledigt am' => $t['done_at'] ?? ''], rows('SELECT * FROM todos WHERE customer_id = ? ORDER BY id', [$c['id']]));
    audit('Datenauskunft', 'kunde', (int) $c['id']);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="datenauskunft-K' . $c['id'] . '.json"');
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

/* ---------- Anmeldung und Konto ---------- */

function page_einrichtung(): void
{
    $code = setup_code();
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = post('username');
        $pw = post_raw('password');
        $err = match (true) {
            !hash_equals($code, strtoupper(post('code'))) => 'Der Einrichtungscode stimmt nicht.',
            post('shop') === '' || mb_strlen(post('shop')) > 60 => 'Bitte den Namen der Werkstatt eingeben (höchstens 60 Zeichen).',
            default => account_error($user, post('name')) ?? password_error($pw, $user) ?? ($pw !== post_raw('password2') ? 'Die Passwörter stimmen nicht überein.' : null),
        };
        if ($err) {
            sleep(1);
        } else {
            $u = transaction(function () use ($user, $pw) {
                if (val('SELECT COUNT(*) FROM users')) {
                    return null;
                }
                set_setting('shop', post('shop'));
                q("INSERT INTO users (username, name, password_hash, role, created_at) VALUES (?, ?, ?, 'admin', ?)", [$user, post('name'), password_hash($pw, PASSWORD_DEFAULT), now()]);
                $id = (int) db()->lastInsertId();
                audit('System eingerichtet', 'benutzer', $id, $id);
                return row('SELECT * FROM users WHERE id = ?', [$id]);
            });
            if ($u) {
                @unlink(data_dir() . '/einrichtungscode.txt');
                login_session($u);
            }
            redirect(url('start'));
        }
    }
    render('Einrichtung', function () use ($err) { ?>
        <form class="card narrow" method="post" action="<?= h(url('einrichtung')) ?>">
            <h1>Willkommen</h1><p>Richten Sie einmalig das System und Ihr Administratorkonto ein.</p>
            <?php if ($err): ?><p class="flash bad" role="alert"><?= h($err) ?></p><?php endif ?>
            <?= csrf_field() ?>
            <label>Einrichtungscode<input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= h(post('code')) ?>"></label>
            <p class="hint">Der Code steht auf dem Server in der Datei <code>data/einrichtungscode.txt</code>. Sie öffnen sie im Plesk-Dateimanager.</p>
            <label>Name der Werkstatt<input name="shop" required maxlength="60" value="<?= h(post('shop')) ?>"></label>
            <label>Ihr Name<input name="name" required maxlength="80" value="<?= h(post('name')) ?>"></label>
            <label>Benutzername<input name="username" required maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= h(post('username')) ?>"></label>
            <label>Passwort<input type="password" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
            <label>Passwort wiederholen<input type="password" name="password2" required autocomplete="new-password"></label>
            <button class="btn primary">Einrichten</button>
        </form>
    <?php });
}

function page_anmelden(): void
{
    if (current_user()) {
        redirect(url('start'));
    }
    unset($_SESSION['pending']); // Neu beginnen, falls vorher jemand den zweiten Schritt abgebrochen hat
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $err = attempt_login(post('username'), post_raw('password'));
        if ($err === null) {
            redirect(url(isset($_SESSION['pending']) ? 'bestaetigen' : 'start'));
        }
        http_response_code(401);
    }
    render('Anmelden', function () use ($err) { ?>
        <form class="card narrow" method="post" action="<?= h(url('anmelden')) ?>">
            <img src="assets/icon.png" alt="" width="64" height="64"><h1><?= h(setting('shop', 'Werkstatt')) ?></h1>
            <p class="flash bad" role="alert" data-passkey-error <?= $err ? '' : 'hidden' ?>><?= h($err) ?></p>
            <?= csrf_field() ?>
            <label>Benutzername<input name="username" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= h(post('username')) ?>"></label>
            <label>Passwort<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="btn primary">Anmelden</button>
            <button class="btn" type="button" data-passkey="login" data-csrf="<?= h($_SESSION['csrf']) ?>" hidden>Mit Passkey anmelden</button>
            <?php if (!legal_missing()): ?><p class="hint center"><a href="<?= h(url('datenschutz')) ?>">Impressum und Datenschutz</a></p><?php endif ?>
        </form>
    <?php });
}

function page_abmelden(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        flash('Sie sind abgemeldet.', 'info');
    }
    redirect(url('anmelden'));
}

function page_passwort(): void
{
    $u = current_user();
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['pwtries'] = ($_SESSION['pwtries'] ?? 0) + 1;
        $pw = post_raw('password');
        $err = match (true) {
            $_SESSION['pwtries'] > 10 => 'Zu viele Versuche. Bitte melden Sie sich ab und neu an.',
            !password_verify(post_raw('old'), $u['password_hash']) => 'Das bisherige Passwort ist falsch.',
            $pw === post_raw('old') => 'Bitte wählen Sie ein neues Passwort.',
            $pw !== post_raw('password2') => 'Die neuen Passwörter stimmen nicht überein.',
            default => password_error($pw, $u['username']),
        };
        if (!$err) {
            set_password((int) $u['id'], $pw, false);
            audit('Passwort geändert', 'benutzer', (int) $u['id']);
            login_session(row('SELECT * FROM users WHERE id = ?', [$u['id']]));
            unset($_SESSION['pwtries']);
            flash('Passwort geändert. Andere Geräte wurden abgemeldet.');
            redirect(url('start'));
        }
    }
    render('Passwort ändern', function () use ($u, $err) { ?>
        <form class="card narrow" method="post" action="<?= h(url('passwort')) ?>">
            <h1>Passwort ändern</h1>
            <?php if ($u['must_change']): ?><p>Bitte legen Sie vor der ersten Nutzung ein eigenes Passwort fest.</p><?php endif ?>
            <?php if ($err): ?><p class="flash bad" role="alert"><?= h($err) ?></p><?php endif ?>
            <?= csrf_field() ?><input type="hidden" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= h($u['username']) ?>">
            <label>Bisheriges Passwort<input type="password" name="old" required autocomplete="current-password"></label>
            <label>Neues Passwort<input type="password" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
            <p class="hint">Mindestens <?= PASSWORD_MIN ?> Zeichen. Gut geeignet sind mehrere zufällige Wörter.</p>
            <label>Neues Passwort wiederholen<input type="password" name="password2" required autocomplete="new-password"></label>
            <button class="btn primary">Speichern</button>
        </form>
    <?php });
}

/* ---------- Verwaltung ---------- */

function account_error(string $username, string $name, int $except = 0): ?string
{
    return match (true) {
        !preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username) => 'Benutzername: 3 bis 40 Zeichen, nur Buchstaben ohne Umlaute, Ziffern, Punkt, Strich.',
        $name === '' || mb_strlen($name) > 80 => 'Bitte einen Namen eingeben (höchstens 80 Zeichen).',
        (bool) val('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $except]) => 'Diesen Benutzernamen gibt es schon.',
        default => null,
    };
}

function page_verwaltung(): void
{
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $err = admin_action(post('aktion'));
        $err === null ? flash('Gespeichert.') : flash($err, 'bad');
        redirect(url('verwaltung'));
    }
    $users = rows('SELECT * FROM users ORDER BY active DESC, fold(name)');
    $log = rows('SELECT a.*, u.name FROM audit a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100');
    $files = array_reverse(glob(data_dir() . '/backups/werkstatt-*.sqlite') ?: []);
    render('Verwaltung', function () use ($users, $log, $files) { ?>
        <div class="head"><h1>Verwaltung</h1><a class="btn" href="<?= h(url('rechtliches')) ?>">Rechtliche Dokumente</a></div>
        <h2>Mitarbeiter</h2>
        <p class="hint"><b>Mitarbeiter</b> legen Kunden, Termine, Tipps und Service-Resets an und bearbeiten sie, löschen aber nichts. <b>Manager</b> dürfen dort zusätzlich löschen, Datenauskunft und Löschprüfung nutzen. <b>Administratoren</b> dürfen alles, auch diese Verwaltung.</p>
        <div class="card list">
            <?php foreach ($users as $u): ?>
                <details class="row-details">
                    <summary><span class="grow"><strong><?= h($u['name']) ?></strong> <small><?= h($u['username']) ?></small></span>
                        <span class="tag"><?= h(ROLES[$u['role']]) ?></span><?php if (!$u['active']): ?><span class="tag late">Gesperrt</span><?php elseif (!$u['attends']): ?><span class="tag">Ohne Zu-/Absagen</span><?php endif ?><?php if (!has_factor($u)): ?><span class="tag soon">Zweiter Faktor fehlt</span><?php endif ?>
                        <small><?= $u['last_login'] ? 'zuletzt ' . h(de_date($u['last_login'])) : 'noch nie angemeldet' ?></small></summary>
                    <form method="post" action="<?= h(url('verwaltung')) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <label>Name<input name="name" required maxlength="80" value="<?= h($u['name']) ?>"></label>
                        <label>Rolle<select name="role"><?php foreach (ROLES as $k => $r): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= h($r) ?></option><?php endforeach ?></select></label>
                        <label>Zugang<select name="active"><option value="1">Aktiv</option><option value="0"<?= $u['active'] ? '' : ' selected' ?>>Gesperrt</option></select></label>
                        <label>Zu- und Absagen bei Terminen<select name="attends"><option value="1">Wird gefragt</option><option value="0"<?= $u['attends'] ? '' : ' selected' ?>>Ausgeschlossen</option></select></label>
                        <label>Neues Startpasswort<input type="password" name="password" autocomplete="new-password" placeholder="leer = unverändert"></label>
                        <label>Passkeys und Authenticator-App<select name="faktoren"><option value="">Unverändert</option><option value="weg">Zurücksetzen (Gerät verloren)</option></select></label>
                        <div class="buttons wide"><button class="btn primary" name="aktion" value="benutzer">Speichern</button></div>
                    </form>
                </details>
            <?php endforeach ?>
        </div>
        <details class="card"><summary><strong>+ Neuer Mitarbeiter</strong></summary>
            <form method="post" action="<?= h(url('verwaltung')) ?>" class="form"><?= csrf_field() ?>
                <label>Name<input name="name" required maxlength="80"></label>
                <label>Benutzername<input name="username" required maxlength="40" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
                <label>Rolle<select name="role"><?php foreach (ROLES as $k => $r): ?><option value="<?= $k ?>"><?= h($r) ?></option><?php endforeach ?></select></label>
                <label>Startpasswort<input type="password" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
                <p class="hint wide">Bei der ersten Anmeldung muss die Person ein eigenes Passwort festlegen und einen Passkey oder eine Authenticator-App einrichten.</p>
                <div class="buttons wide"><button class="btn primary" name="aktion" value="neu">Anlegen</button></div>
            </form></details>
        <h2>Werkstatt</h2>
        <form method="post" action="<?= h(url('verwaltung')) ?>" class="card form"><?= csrf_field() ?>
            <label>Name der Werkstatt<input name="shop" required maxlength="60" value="<?= h(setting('shop')) ?>"></label>
            <div class="buttons wide"><button class="btn primary" name="aktion" value="werkstatt">Speichern</button></div></form>
        <?php screens_admin() ?>
        <h2>Datensicherung</h2>
        <section class="card">
            <p>Bei der ersten Anmeldung des Tages wird automatisch ein Backup erstellt und 30 Tage aufbewahrt.
                Letztes Backup: <strong><?= $files ? h(de_date(date('Y-m-d H:i:s', filemtime($files[0])))) : 'noch keines' ?></strong></p>
            <form method="post" action="<?= h(url('backup')) ?>" data-download><?= csrf_field() ?><button class="btn">Aktuelles Backup herunterladen</button></form>
            <p class="hint">Die Datei enthält alle Kundendaten. Bewahren Sie sie verschlüsselt oder unter Verschluss auf.</p>
        </section>
        <h2>Protokoll</h2>
        <div class="card scroll"><table class="log"><thead><tr><th>Zeit</th><th>Benutzer</th><th>Vorgang</th><th>Bereich</th><th>Nr.</th></tr></thead><tbody>
            <?php foreach ($log as $a): ?><tr><td><?= h(de_date($a['at'])) ?></td><td><?= h($a['name'] ?? '–') ?></td><td><?= h($a['action']) ?></td><td><?= h(ucfirst($a['entity'])) ?></td><td><?= h($a['entity_id']) ?></td></tr><?php endforeach ?>
        </tbody></table></div>
    <?php }, 'verwaltung');
}

function admin_action(string $action): ?string
{
    if ($action === 'werkstatt') {
        if (post('shop') === '' || mb_strlen(post('shop')) > 60) {
            return 'Bitte einen Namen eingeben (höchstens 60 Zeichen).';
        }
        set_setting('shop', post('shop'));
        audit('Einstellungen geändert');
        return null;
    }
    if ($action === 'fernseher') {
        return screens_admin_action();
    }
    $role = isset(ROLES[post('role')]) ? post('role') : 'mitarbeiter';
    $pw = post_raw('password');
    if ($action === 'neu') {
        if ($e = account_error(post('username'), post('name')) ?? password_error($pw, post('username'))) {
            return $e;
        }
        q('INSERT INTO users (username, name, password_hash, role, must_change, created_at) VALUES (?, ?, ?, ?, 1, ?)',
            [post('username'), post('name'), password_hash($pw, PASSWORD_DEFAULT), $role, now()]);
        audit('Angelegt', 'benutzer', (int) db()->lastInsertId());
        return null;
    }
    if ($action === 'benutzer') {
        $u = row('SELECT * FROM users WHERE id = ?', [(int) post('id')]) ?? fail(404, 'Benutzer nicht gefunden.');
        $id = (int) $u['id'];
        $active = post('active') === '1' ? 1 : 0;
        if ($e = account_error($u['username'], post('name'), $id) ?? ($pw !== '' ? password_error($pw, $u['username']) : null)) {
            return $e;
        }
        if ($id === (int) current_user()['id'] && (!$active || $role !== 'admin')) {
            return 'Sie können sich nicht selbst sperren oder die Administratorrechte entziehen.';
        }
        if ($id === (int) current_user()['id'] && post('faktoren') === 'weg') {
            return 'Ihre eigenen Geräte verwalten Sie im Menü unter „Anmeldung & Sicherheit“.';
        }
        if ($id === (int) current_user()['id'] && $pw !== '') {
            return 'Ihr eigenes Passwort ändern Sie unten im Menü über „Passwort ändern“.';
        }
        $attends = in_array(post('attends'), ['0', '1'], true) ? (int) post('attends') : (int) $u['attends'];
        q('UPDATE users SET name = ?, role = ?, active = ?, attends = ? WHERE id = ?', [post('name'), $role, $active, $attends, $id]);
        if ($role !== $u['role']) {
            audit('Rolle geändert: ' . ROLES[$role], 'benutzer', $id);
        }
        if (!$active) {
            reset_factors($id); // Beendet Sitzungen und entfernt nicht mehr benötigte Anmeldedaten
        }
        if ($pw !== '') {
            set_password($id, $pw, true);
        }
        if (post('faktoren') === 'weg') {
            reset_factors($id);
            audit('Zweiter Faktor zurückgesetzt', 'benutzer', $id);
        }
        audit($pw !== '' ? 'Passwort zurückgesetzt' : 'Geändert', 'benutzer', $id);
        return null;
    }
    return 'Unbekannte Aktion.';
}

function page_backup(): void
{
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect(url('verwaltung'));
    }
    $file = data_dir() . '/backups/download-' . bin2hex(random_bytes(8)) . '.sqlite';
    backup_to($file);
    audit('Backup heruntergeladen');
    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: attachment; filename="werkstatt-' . date('Y-m-d-Hi') . '.sqlite"');
    $h = fopen($file, 'rb');
    unlink($file); // Bleibt lesbar, bis die Übertragung fertig ist
    while (ob_get_level()) {
        ob_end_clean();
    }
    fpassthru($h);
}
