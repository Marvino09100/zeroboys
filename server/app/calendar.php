<?php
declare(strict_types=1);

// Terminkalender sowie Erinnerungen an HU und Service.

const WEEKDAYS = ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
const MONTHS = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
const CONTACT_WAYS = ['E-Mail', 'Telefon', 'SMS'];

const APPOINTMENT_SQL = 'SELECT a.*, c.first_name, c.last_name, c.company, c.phone, c.mobile, v.make, v.model, v.plate,
    (SELECT group_concat(t.user_id || \':\' || t.answer) FROM attendance t JOIN users u ON u.id = t.user_id AND u.active = 1 AND u.attends = 1
        WHERE t.appointment_id = a.id AND t.slot = a.date || \' \' || a.start || \' \' || a.until AND t.user_id IS NOT a.created_by) AS answers
    FROM appointments a
    LEFT JOIN customers c ON c.id = a.customer_id LEFT JOIN vehicles v ON v.id = a.vehicle_id';

function weekday(string $date): string
{
    return WEEKDAYS[(int) date('N', strtotime($date)) - 1];
}

/* ---------- Termine ---------- */

function appointment_who(array $a): string
{
    return $a['customer_id'] ? customer_name($a) : $a['guest'];
}

function appointment_car(array $a): string
{
    return $a['vehicle_id'] ? "{$a['make']} {$a['model']}" : '';
}

function status_tag(array $a): string
{
    return $a['status'] === 'Geplant' ? '' : '<span class="tag' . ($a['status'] === 'Abgesagt' ? ' late' : '') . '">' . h($a['status']) . '</span>';
}

/* ---------- Teilnahme ---------- */

/** Gültige Antworten: Benutzer => zugesagt */
function answers(array $a): array
{
    $out = [];
    foreach (array_filter(explode(',', (string) $a['answers'])) as $x) {
        [$user, $yes] = explode(':', $x);
        $out[(int) $user] = $yes === '1';
    }
    return $out;
}

function is_creator(array $a): bool
{
    return (int) $a['created_by'] === (int) current_user()['id'];
}

/** Wer nicht antwortet (Ersteller oder in der Verwaltung ausgeschlossen), sieht den Stand aller Antworten. */
function can_answer(array $a): bool
{
    return !is_creator($a) && current_user()['attends'];
}

/** Farbe in den Übersichten: die eigene Antwort, sonst der Stand aller Antworten. */
function answer_class(array $a): string
{
    $all = $a['status'] === 'Geplant' ? answers($a) : [];
    if (!can_answer($a)) {
        return match (true) {
            !$all => '',
            !in_array(false, $all, true) => ' yes',
            !in_array(true, $all, true) => ' no',
            default => ' mixed',
        };
    }
    $mine = $all[(int) current_user()['id']] ?? null;
    return $mine === null ? '' : ($mine ? ' yes' : ' no');
}

function answer_tags(array $a): string
{
    if ($a['status'] !== 'Geplant') {
        return '';
    }
    $yes = count(array_filter(answers($a)));
    $no = count(answers($a)) - $yes;
    $tag = fn (int $n, string $class, string $sign, string $word) => $n ? "<span class=\"tag $class\" title=\"$n $word\"><span aria-hidden=\"true\">$sign $n</span><span class=\"sr\">$n $word</span></span>" : '';
    return $tag($yes, 'good', '✓', 'zugesagt') . $tag($no, 'late', '✗', 'abgesagt');
}

function answer_action(array $a, string $action): ?string
{
    if (is_creator($a)) {
        return 'Sie haben den Termin selbst angelegt. Zu- und absagen können nur die anderen.';
    }
    if (!can_answer($a)) {
        return 'Sie nehmen nicht an den Zu- und Absagen teil. Das legt die Verwaltung fest.';
    }
    if ($a['status'] !== 'Geplant' || $a['date'] < date('Y-m-d')) {
        return 'Für diesen Termin ist keine Antwort mehr möglich.';
    }
    $me = current_user()['id'];
    if ($action === 'offen') {
        q('DELETE FROM attendance WHERE appointment_id = ? AND user_id = ?', [$a['id'], $me]);
        flash('Ihre Antwort wurde zurückgenommen.');
        return null;
    }
    q('INSERT INTO attendance (appointment_id, user_id, answer, slot, at) VALUES (?, ?, ?, ?, ?)
        ON CONFLICT(appointment_id, user_id) DO UPDATE SET answer = excluded.answer, slot = excluded.slot, at = excluded.at',
        [$a['id'], $me, $action === 'zusage' ? 1 : 0, "{$a['date']} {$a['start']} {$a['until']}", now()]);
    flash($action === 'zusage' ? 'Sie haben zugesagt.' : 'Sie haben abgesagt.');
    return null;
}

function answer_section(array $a): void
{
    $all = answers($a);
    $open = $a['status'] === 'Geplant' && $a['date'] >= date('Y-m-d');
    $names = ['yes' => [], 'no' => [], 'open' => []];
    foreach (rows('SELECT id, name FROM users WHERE active = 1 AND attends = 1 AND id IS NOT ? ORDER BY fold(name)', [$a['created_by']]) as $u) {
        $names[!isset($all[$u['id']]) ? 'open' : ($all[$u['id']] ? 'yes' : 'no')][] = $u['name'];
    }
    $me = (int) current_user()['id'];
    $moved = !isset($all[$me]) && can_answer($a) && val('SELECT 1 FROM attendance WHERE appointment_id = ? AND user_id = ?', [$a['id'], $me]);
    if (!$all && (!$open || !$names['open'])) {
        return;
    } ?>
    <h2 id="teilnahme">Teilnahme</h2>
    <section class="card answers">
        <?php if ($open && can_answer($a)): ?>
            <?php if ($moved): ?><p class="flash warn">Der Termin wurde seit Ihrer Antwort verschoben. Bitte antworten Sie noch einmal.</p><?php endif ?>
            <form method="post" action="<?= h(url('termin', ['id' => $a['id']])) ?>" class="buttons"><?= csrf_field() ?>
                <button class="btn yes" name="aktion" value="zusage" aria-pressed="<?= ($all[$me] ?? null) === true ? 'true' : 'false' ?>">✓ Ich nehme teil</button>
                <button class="btn no" name="aktion" value="absage" aria-pressed="<?= ($all[$me] ?? null) === false ? 'true' : 'false' ?>">✗ Ich nehme nicht teil</button>
                <?php if (isset($all[$me])): ?><button class="btn" name="aktion" value="offen">Antwort zurücknehmen</button><?php endif ?></form>
        <?php endif;
        details(['Zugesagt' => h(implode(', ', $names['yes'])), 'Abgesagt' => h(implode(', ', $names['no']))] + ($open ? ['Noch keine Antwort' => h(implode(', ', $names['open']))] : [])) ?>
    </section>
<?php }

/** Erklärt die Farben unter den Übersichten. */
function answer_legend(): void
{ ?>
    <p class="legend hint"><span class="key yes"></span> zugesagt <span class="key no"></span> abgesagt <span class="key mixed"></span> teils, teils. <?= current_user()['attends'] ? 'Bei eigenen Terminen zählen die Antworten der anderen, sonst Ihre eigene.' : 'Es zählen die Antworten aller, die gefragt sind.' ?></p>
<?php }

/** Ausführliche Liste, z. B. für Tagesansicht, Startseite und Kundenseite. */
function appointment_list(array $list, bool $withDate): void
{ ?>
    <div class="card list">
        <?php foreach ($list as $a): ?>
            <a class="row<?= $a['status'] === 'Abgesagt' ? ' off' : '' ?><?= answer_class($a) ?>" href="<?= h(url('termin', ['id' => $a['id']])) ?>">
                <span class="when"><?php if ($withDate): ?><?= h(substr(weekday($a['date']), 0, 2) . ', ' . de_date($a['date'])) ?><br><?php endif ?><strong><?= h($a['start']) ?></strong>–<?= h($a['until']) ?></span>
                <span class="grow"><strong><?= h($a['title']) ?></strong><br><small><?= h(implode(' · ', array_filter([appointment_who($a), appointment_car($a)]))) ?></small></span>
                <?= plate((string) $a['plate']) ?><span class="tags"><?= answer_tags($a) . status_tag($a) ?></span>
            </a>
        <?php endforeach ?>
    </div>
<?php }

function upcoming(string $column, int $id): array
{
    return rows(APPOINTMENT_SQL . " WHERE a.$column = ? AND a.date >= ? AND a.status = 'Geplant' ORDER BY a.date, a.start", [$id, date('Y-m-d')]);
}

/** Monatsraster. Am Handy zeigt jeder Tag nur die Anzahl, Antippen öffnet die Tagesansicht. */
function month_grid(string $d, DateTimeImmutable $from, DateTimeImmutable $to, array $list, callable $link): void
{
    $days = [];
    foreach ($list as $a) {
        $days[$a['date']][] = $a;
    } ?>
    <div class="month">
        <?php foreach (WEEKDAYS as $w): ?><span class="wd" aria-hidden="true"><?= h(substr($w, 0, 2)) ?></span><?php endforeach ?>
        <?php for ($t = $from; $t <= $to; $t = $t->modify('+1 day')):
            $date = $t->format('Y-m-d');
            $own = $days[$date] ?? [];
            $count = count(array_filter($own, fn ($a) => $a['status'] !== 'Abgesagt')); ?>
            <section class="mday<?= $date === date('Y-m-d') ? ' today' : '' ?><?= substr($date, 0, 7) === substr($d, 0, 7) ? '' : ' other' ?>">
                <a class="num" href="<?= $link($date, 'tag') ?>" aria-label="<?= h(weekday($date) . ', ' . de_date($date) . ', ' . ($count === 1 ? '1 Termin' : "$count Termine")) ?>"><span><?= $t->format('j') ?></span><?php if ($count): ?><b><?= $count ?></b><?php endif ?><span class="dots" aria-hidden="true"><?php foreach (array_slice(array_filter(array_map('answer_class', $own)), 0, 4) as $c): ?><i class="key<?= $c ?>"></i><?php endforeach ?></span></a>
                <?php foreach (array_slice($own, 0, 3) as $a): ?>
                    <a class="mini<?= ['Erledigt' => ' done', 'Abgesagt' => ' off'][$a['status']] ?? answer_class($a) ?>" href="<?= h(url('termin', ['id' => $a['id']])) ?>" title="<?= h("{$a['start']}–{$a['until']} {$a['title']}, " . appointment_who($a)) ?>"><?= h($a['start']) ?> <strong><?= h($a['title']) ?></strong></a>
                <?php endforeach ?>
                <?php if (count($own) > 3): ?><a class="more-days" href="<?= $link($date, 'tag') ?>">+ <?= count($own) - 3 ?> weitere</a><?php endif ?>
            </section>
        <?php endfor ?>
    </div>
<?php }

function page_termine(): void
{
    $d = get('d');
    if (!valid_date($d) || $d < '2000-01-01' || $d > '2099-12-31') {
        $d = date('Y-m-d');
    }
    $view = in_array(get('ansicht'), ['tag', 'monat'], true) ? get('ansicht') : 'woche';
    $base = new DateTimeImmutable($d);
    [$from, $to, $prev, $next, $title] = match ($view) {
        'tag' => [$base, $base, $base->modify('-1 day'), $base->modify('+1 day'), weekday($d) . ', ' . de_date($d)],
        // Ganze Wochen, damit das Raster immer mit Montag beginnt
        'monat' => [$base->modify('first day of this month')->modify('monday this week'), $base->modify('last day of this month')->modify('sunday this week'),
            $base->modify('first day of last month'), $base->modify('first day of next month'), MONTHS[(int) $base->format('n') - 1] . $base->format(' Y')],
        default => [$base->modify('monday this week'), $base->modify('sunday this week'), $base->modify('-7 days'), $base->modify('+7 days'),
            'Woche ' . $base->format('W') . ': ' . $base->modify('monday this week')->format('d.m.') . ' bis ' . $base->modify('sunday this week')->format('d.m.Y')],
    };
    $list = rows(APPOINTMENT_SQL . ' WHERE a.date BETWEEN ? AND ? ORDER BY a.date, a.start, a.id', [$from->format('Y-m-d'), $to->format('Y-m-d')]);
    $today = date('Y-m-d');
    // Neuer Termin: heute, wenn es im gezeigten Zeitraum liegt, sonst dessen erster Tag
    $first = $view === 'monat' ? $base->format('Y-m-01') : $from->format('Y-m-d');
    $new = $first <= $today && $today <= ($view === 'monat' ? $base->format('Y-m-t') : $to->format('Y-m-d')) ? $today : $first;
    render('Termine', function () use ($d, $view, $from, $to, $prev, $next, $list, $title, $today, $new) {
        $link = fn (string $date, string $v) => h(url('termine', ['d' => $date] + ($v !== 'woche' ? ['ansicht' => $v] : [])));
        $day = $view === 'tag'; ?>
        <div class="head"><h1>Termine</h1>
            <button class="btn deskonly" type="button" data-print>Drucken</button>
            <a class="btn" href="<?= h(url('vormerkungen')) ?>">Vorgemerkt</a>
            <a class="btn" href="<?= h(url('erinnerungen')) ?>">Erinnerungen</a>
            <a class="btn primary" href="<?= h(url('formular', ['typ' => 'termin', 'd' => $new])) ?>">+ Neuer Termin</a></div>
        <div class="calbar">
            <a class="btn" href="<?= $link($prev->format('Y-m-d'), $view) ?>" aria-label="Zurück">‹</a>
            <a class="btn" href="<?= $link($today, $view) ?>">Heute</a>
            <a class="btn" href="<?= $link($next->format('Y-m-d'), $view) ?>" aria-label="Weiter">›</a>
            <h2><?= h($title) ?></h2>
            <form method="get" action=""><input type="hidden" name="p" value="termine"><?php if ($view !== 'woche'): ?><input type="hidden" name="ansicht" value="<?= $view ?>"><?php endif ?>
                <input type="date" name="d" value="<?= h($d) ?>" aria-label="Zu Datum springen" data-jump></form>
            <nav class="views" aria-label="Ansicht"><?php foreach (['tag' => 'Tag', 'woche' => 'Woche', 'monat' => 'Monat'] as $v => $label): ?><a class="btn" href="<?= $link($d, $v) ?>"<?= $v === $view ? ' aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach ?></nav>
        </div>
        <?php if ($view === 'monat'): month_grid($d, $from, $to, $list, $link); ?>
        <?php elseif ($day): ?>
            <?php $list ? appointment_list($list, false) : print('<p class="empty">Keine Termine an diesem Tag.</p>') ?>
        <?php else: ?>
            <div class="week">
                <?php for ($i = 0; $i < 7; $i++):
                    $date = $from->modify("+$i days")->format('Y-m-d');
                    $own = array_filter($list, fn ($a) => $a['date'] === $date); ?>
                    <section class="day<?= $date === $today ? ' today' : '' ?><?= $own ? '' : ' free' ?>">
                        <header><a href="<?= $link($date, 'tag') ?>"><strong><?= h(WEEKDAYS[$i]) ?></strong> <?= h(date('d.m.', strtotime($date))) ?></a>
                            <a class="plus" href="<?= h(url('formular', ['typ' => 'termin', 'd' => $date])) ?>" aria-label="Neuer Termin am <?= h(WEEKDAYS[$i] . ', ' . de_date($date)) ?>">+</a></header>
                        <?php foreach ($own as $a): ?>
                            <a class="slot<?= ['Erledigt' => ' done', 'Abgesagt' => ' off'][$a['status']] ?? answer_class($a) ?>" href="<?= h(url('termin', ['id' => $a['id']])) ?>">
                                <span><?= h("{$a['start']}–{$a['until']}") ?></span><strong><?= h($a['title']) ?></strong>
                                <small><?= h(appointment_who($a)) ?></small>
                                <?php if ($a['vehicle_id']): ?><?= $a['plate'] !== '' ? plate($a['plate']) : '<small>' . h(appointment_car($a)) . '</small>' ?><?php endif ?>
                                <?= status_tag($a) ?><?php if ($t = answer_tags($a)): ?><span class="tags left"><?= $t ?></span><?php endif ?></a>
                        <?php endforeach ?>
                    </section>
                <?php endfor ?>
            </div>
        <?php endif;
        if ($list) {
            answer_legend();
        }
    }, 'termine');
}

function page_termin(): void
{
    $a = row(APPOINTMENT_SQL . ' WHERE a.id = ?', [get_id()]) ?? fail(404, 'Dieser Termin existiert nicht oder wurde gelöscht.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (in_array(post('aktion'), ['haken', 'punkte', 'punktweg'], true)) {
            if ($err = checklist_action(post('aktion'), (int) $a['id'])) {
                flash($err, 'bad');
            }
            redirect(url('termin', ['id' => $a['id']]) . '#checkliste');
        }
        if (in_array(post('aktion'), ['zusage', 'absage', 'offen'], true)) {
            if ($err = answer_action($a, post('aktion'))) {
                flash($err, 'bad');
            }
            redirect(url('termin', ['id' => $a['id']]));
        }
        $status = post('status');
        if (!in_array($status, entity('termin')['fields']['status'][3]['options'], true)) {
            fail(422, 'Unbekannter Status.');
        }
        q('UPDATE appointments SET status = ?, version = version + 1, updated_at = ?, updated_by = ? WHERE id = ?', [$status, now(), current_user()['id'], $a['id']]);
        audit("Termin: $status", 'termin', (int) $a['id']);
        flash("Status geändert: $status.");
        redirect(url('termin', ['id' => $a['id']]));
    }
    render($a['title'], function () use ($a) {
        $tel = fn (?string $n) => $n ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $n)) . '">' . h($n) . '</a>' : '';
        crumbs(['Termine' => url('termine', ['d' => $a['date']]), $a['title'] => null]); ?>
        <div class="head"><h1><?= h($a['title']) ?> <?= status_tag($a) ?></h1><?php cast_button('termin', (int) $a['id']); actions('termin', $a) ?></div>
        <section class="card">
            <?php details([
                'Tag' => h(weekday($a['date']) . ', ' . de_date($a['date'])),
                'Uhrzeit' => h("{$a['start']} bis {$a['until']}"),
                'Art' => h($a['kind']),
                'Kunde' => $a['customer_id'] ? '<a href="' . h(url('kunde', ['id' => $a['customer_id']])) . '">' . h(customer_name($a)) . '</a>' : h($a['guest']),
                'Fahrzeug' => $a['vehicle_id'] ? '<a href="' . h(url('fahrzeug', ['id' => $a['vehicle_id']])) . '">' . h(appointment_car($a)) . '</a> ' . plate($a['plate']) : '',
                'Telefon' => $tel($a['phone']), 'Mobil' => $tel($a['mobile']),
                'Notizen' => text($a['notes']),
            ]); ?>
        </section>
        <?php answer_section($a) ?>
        <div class="buttons stack">
            <?php if ($a['status'] === 'Geplant' && $a['vehicle_id']): ?><a class="btn primary" href="<?= h(url('formular', ['typ' => 'eintrag', 'zu' => $a['vehicle_id'], 'termin' => $a['id']])) ?>">Erledigt und in Historie eintragen</a><?php endif ?>
            <?php foreach ($a['status'] === 'Geplant' ? ['Erledigt' => 'Nur als erledigt markieren', 'Abgesagt' => 'Ganzen Termin absagen'] : ['Geplant' => 'Wieder auf „Geplant“ setzen'] as $s => $label): ?>
                <form method="post" action="<?= h(url('termin', ['id' => $a['id']])) ?>"><?= csrf_field() ?><button class="btn" name="status" value="<?= $s ?>"><?= h($label) ?></button></form>
            <?php endforeach ?>
        </div>
        <?php if (!$a['customer_id']): ?><p class="hint">Noch kein Kunde zugeordnet. Legen Sie den Kunden an und wählen Sie ihn danach hier über „Bearbeiten“ aus.</p><?php endif;
        checklist_section($a);
        echo meta_line($a);
    }, 'termine');
}

/** Treffer für die Kundenauswahl im Terminformular. */
function page_kundenwahl(): void
{
    $q = mb_substr(get('q'), 0, 200);
    $out = [];
    if (mb_strlen($q) >= 2) {
        [$where, $par] = customer_search($q);
        foreach (rows("SELECT c.* FROM customers c WHERE $where ORDER BY fold(CASE WHEN c.last_name <> '' THEN c.last_name ELSE c.company END), c.id LIMIT 8", $par) as $c) {
            foreach (rows('SELECT * FROM vehicles WHERE customer_id = ? ORDER BY id DESC LIMIT 10', [$c['id']]) as $v) {
                $out[] = ['c' => $c['id'], 'v' => $v['id'], 'name' => customer_name($c), 'car' => trim("{$v['make']} {$v['model']} {$v['plate']}")];
            }
            $out[] = ['c' => $c['id'], 'v' => '', 'name' => customer_name($c), 'car' => 'ohne Fahrzeug'];
        }
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function customer_picker(array $data): void
{
    $c = $data['customer_id'] ? row('SELECT * FROM customers WHERE id = ?', [$data['customer_id']]) : null;
    $v = $data['vehicle_id'] ? row('SELECT * FROM vehicles WHERE id = ?', [$data['vehicle_id']]) : null; ?>
    <div class="field wide" data-pick>
        <label for="pick">Kunde und Fahrzeug</label>
        <input type="hidden" name="customer_id" value="<?= h($c['id'] ?? '') ?>"><input type="hidden" name="vehicle_id" value="<?= h($v['id'] ?? '') ?>">
        <div class="picked"<?= $c ? '' : ' hidden' ?>><strong><?= $c ? h(customer_name($c) . ($v ? " · {$v['make']} {$v['model']} {$v['plate']}" : '')) : '' ?></strong><button class="btn" type="button">Ändern</button></div>
        <input id="pick" type="search" placeholder="Suchen: Name, Kennzeichen, Telefon …" autocomplete="off" maxlength="200" autocapitalize="none"<?= $c ? ' hidden' : '' ?>>
        <div class="picks" role="group" aria-label="Treffer" aria-live="polite"></div>
    </div>
<?php }

/* ---------- Erinnerungen ---------- */

/**
 * Liest die erlaubten Kontaktwege. Ältere Einträge waren freier Text.
 * Ist etwas daran unklar („kein Telefon“), gilt nichts als erlaubt.
 */
function contact_ways(string $s): array
{
    $map = ['e-mail' => 'E-Mail', 'email' => 'E-Mail', 'mail' => 'E-Mail', 'telefon' => 'Telefon', 'telefonanruf' => 'Telefon', 'anruf' => 'Telefon', 'sms' => 'SMS'];
    $out = [];
    foreach (preg_split('~[,;/+&]|\bund\b~u', mb_strtolower($s)) as $t) {
        if (($t = trim($t)) === '') {
            continue;
        }
        if (!isset($map[$t])) {
            return [];
        }
        $out[] = $map[$t];
    }
    return array_values(array_intersect(CONTACT_WAYS, $out));
}

/** Fahrzeuge mit fälliger HU (bis Ende nächsten Monats) oder fälligem Service (30 Tage oder Kilometerstand). */
function due_vehicles(int $limit, ?int $id = null): array
{
    $hu = date('Y-m', strtotime('first day of next month'));
    $soon = date('Y-m-d', strtotime('+30 days'));
    // Je Fahrzeug zählt nur der neueste Eintrag mit Service-Angabe.
    $list = rows("SELECT v.*, c.salutation, c.first_name, c.last_name, c.company, c.email, c.phone, c.mobile, c.consent_date, c.consent_ways, n.next_date, n.next_km,
            (SELECT MIN(date || ' ' || start) FROM appointments WHERE vehicle_id = v.id AND status = 'Geplant' AND date >= ?) AS appointment
        FROM vehicles v JOIN customers c ON c.id = v.customer_id
        LEFT JOIN history n ON n.id = (SELECT id FROM history WHERE vehicle_id = v.id AND (next_date <> '' OR next_km IS NOT NULL) ORDER BY date DESC, id DESC LIMIT 1)
        WHERE ((v.hu <> '' AND v.hu <= ?) OR (n.next_date <> '' AND n.next_date <= ?) OR (n.next_km IS NOT NULL AND v.km >= n.next_km))" . ($id ? ' AND v.id = ' . $id : '') . "
        ORDER BY MIN(CASE WHEN v.hu <> '' THEN v.hu ELSE '9999' END, CASE WHEN n.next_date <> '' THEN n.next_date ELSE '9999' END), v.id LIMIT $limit", [date('Y-m-d'), $hu, $soon]);
    foreach ($list as &$v) {
        $v['due'] = [];
        if ($v['hu'] !== '' && $v['hu'] <= $hu) {
            $v['due'][] = ['key' => "hu:{$v['hu']}", 'tag' => 'HU ' . de_date($v['hu']), 'late' => $v['hu'] < date('Y-m'), 'text' => 'Hauptuntersuchung (HU), fällig ' . de_date($v['hu'])];
        }
        if ($v['next_date'] && $v['next_date'] <= $soon) {
            $v['due'][] = ['key' => "service:{$v['next_date']}", 'tag' => 'Service ' . de_date($v['next_date']), 'late' => $v['next_date'] < date('Y-m-d'), 'text' => 'Service, fällig am ' . de_date($v['next_date'])];
        }
        if ($v['next_km'] !== null && $v['km'] !== null && $v['km'] >= $v['next_km']) {
            $v['due'][] = ['key' => "km:{$v['next_km']}", 'tag' => 'Service bei ' . de_km($v['next_km']), 'late' => true, 'text' => 'Service, fällig bei ' . de_km($v['next_km'])];
        }
        $done = array_column(rows('SELECT due, MAX(at) AS at FROM reminders WHERE vehicle_id = ? GROUP BY due', [$v['id']]), 'at', 'due');
        $v['reminded'] = array_diff(array_column($v['due'], 'key'), array_keys($done)) ? null : max(array_map(fn ($d) => $done[$d['key']], $v['due']));
        $v['ways'] = $v['consent_date'] !== '' ? contact_ways($v['consent_ways']) : [];
    }
    return $list;
}

function due_tags(array $v): void
{
    foreach ($v['due'] as $d) {
        echo '<span class="tag ' . ($d['late'] ? 'late' : 'soon') . '">' . h($d['tag']) . '</span>';
    }
    if ($v['appointment']) {
        echo '<span class="tag">Termin ' . h(de_date(substr($v['appointment'], 0, 10))) . '</span>';
    }
}

function page_erinnerungen(): void
{
    $groups = ['open' => [], 'no' => [], 'done' => []];
    foreach (due_vehicles(500) as $v) {
        $groups[$v['appointment'] || $v['reminded'] ? 'done' : ($v['ways'] ? 'open' : 'no')][] = $v;
    }
    render('Erinnerungen', function () use ($groups) {
        crumbs(['Termine' => url('termine'), 'Erinnerungen' => null]); ?>
        <h1>HU- und Service-Erinnerungen</h1>
        <p>Hier stehen Fahrzeuge, deren HU bis Ende nächsten Monats oder deren Service in den nächsten 30 Tagen fällig ist. Das System bereitet die Nachricht vor, abgeschickt wird sie von Ihnen.</p>
        <?php foreach ([
            'open' => ['Jetzt erinnern', 'Derzeit ist niemand zu erinnern.'],
            'no' => ['Ohne gültige Einwilligung', ''],
            'done' => ['Bereits erinnert oder Termin vereinbart', ''],
        ] as $g => [$title, $empty]): if (!$groups[$g] && $empty === '') continue; ?>
            <h2><?= h($title) ?> (<?= count($groups[$g]) ?>)</h2>
            <?php if ($g === 'no'): ?><p class="hint">Diese Kunden bitte nicht anschreiben oder anrufen. Fragen Sie beim nächsten Besuch, ob Erinnerungen gewünscht sind.</p><?php endif ?>
            <?php if (!$groups[$g]): ?><p class="empty"><?= h($empty) ?></p><?php else: ?>
                <div class="card list"><?php foreach ($groups[$g] as $v): ?>
                    <a class="row" href="<?= h(url('erinnerung', ['id' => $v['id']])) ?>">
                        <span class="grow"><strong><?= h(customer_name($v)) ?></strong><br><small><?= h("{$v['make']} {$v['model']}" . ($v['reminded'] ? ' · erinnert am ' . de_date(substr($v['reminded'], 0, 10)) : '')) ?></small></span>
                        <?= plate($v['plate']) ?><span class="tags"><?php due_tags($v) ?></span></a>
                <?php endforeach ?></div>
            <?php endif;
        endforeach;
    }, 'termine');
}

function reminder_text(array $v): string
{
    $l = legal_data();
    $name = $v['last_name'] !== '' && in_array($v['salutation'], ['Frau', 'Herr'], true) ? " {$v['salutation']} {$v['last_name']}" : ($v['last_name'] !== '' ? ' ' . trim("{$v['first_name']} {$v['last_name']}") : '');
    $contact = $l['telefon'] !== '' ? "rufen Sie uns an unter {$l['telefon']} oder antworten Sie einfach auf diese Nachricht" : 'antworten Sie einfach auf diese Nachricht';
    return "Guten Tag$name,\n\nfür Ihr Fahrzeug {$v['make']} {$v['model']}" . ($v['plate'] !== '' ? " ({$v['plate']})" : '') . " steht an:\n\n"
        . implode("\n", array_map(fn ($d) => "- {$d['text']}", $v['due']))
        . "\n\nFür einen Termin $contact.\n\nFreundliche Grüße\n" . setting('shop', 'Ihre Werkstatt')
        . "\n\nSie erhalten diese Erinnerung, weil Sie eingewilligt haben. Möchten Sie keine mehr, genügt eine kurze Antwort.";
}

function page_erinnerung(): void
{
    $id = (int) find_or_404('fahrzeug', get_id())['id'];
    $v = due_vehicles(1, $id)[0] ?? null;
    if (!$v) {
        flash('Für dieses Fahrzeug ist derzeit nichts fällig.', 'info');
        redirect(url('fahrzeug', ['id' => $id]));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $way = post('weg');
        if (!in_array($way, $v['ways'], true)) {
            fail(422, 'Für diesen Kontaktweg liegt keine Einwilligung vor.');
        }
        transaction(function () use ($v, $way, $id) {
            foreach ($v['due'] as $d) {
                q('INSERT INTO reminders (vehicle_id, due, way, at, user_id) VALUES (?, ?, ?, ?, ?)', [$id, $d['key'], $way, now(), current_user()['id']]);
            }
            audit("Erinnert ($way)", 'fahrzeug', $id);
        });
        flash('Erinnerung vermerkt.');
        redirect(url('erinnerungen'));
    }
    $sent = rows('SELECT r.at, r.way, u.name, group_concat(r.due) AS due FROM reminders r LEFT JOIN users u ON u.id = r.user_id WHERE r.vehicle_id = ? GROUP BY r.at, r.way, u.name ORDER BY r.at DESC LIMIT 10', [$id]);
    render('Erinnerung', function () use ($v, $id, $sent) {
        $text = reminder_text($v);
        $crlf = str_replace("\n", "\r\n", $text);
        $subject = 'Erinnerung: ' . implode(' und ', array_unique(array_map(fn ($d) => str_starts_with($d['key'], 'hu') ? 'Hauptuntersuchung' : 'Service', $v['due']))) . ' fällig';
        $num = preg_replace('/[^0-9+]/', '', $v['mobile'] ?: $v['phone']);
        $kunde = url('formular', ['typ' => 'kunde', 'id' => $v['customer_id']]);
        crumbs(['Termine' => url('termine'), 'Erinnerungen' => url('erinnerungen'), customer_name($v) => null]); ?>
        <div class="head"><h1><?= h(customer_name($v)) ?></h1>
            <a class="btn" href="<?= h(url('fahrzeug', ['id' => $id])) ?>">Fahrzeug öffnen</a>
            <a class="btn" href="<?= h(url('formular', ['typ' => 'termin', 'fahrzeug' => $id, 'faellig' => 1])) ?>">+ Termin vereinbaren</a></div>
        <section class="card"><p><strong><?= h("{$v['make']} {$v['model']}") ?></strong> <?= plate($v['plate']) ?></p><p class="tags left"><?php due_tags($v) ?></p></section>
        <?php if (!$v['ways']): ?>
            <section class="card"><h2>Keine gültige Einwilligung</h2>
                <p><?= $v['consent_ways'] !== '' ? 'Der eingetragene Kontaktweg „' . h($v['consent_ways']) . '“ ist nicht eindeutig. Bitte prüfen Sie die Einwilligung und kreuzen Sie die Wege im Kundenformular neu an.' : 'Ohne Einwilligung dürfen Sie diesen Kunden in der Regel nicht per E-Mail, Telefon oder SMS an HU und Service erinnern.' ?></p>
                <div class="buttons"><a class="btn" href="<?= h(url('dokument', ['d' => 'einwilligung'])) ?>">Einwilligung zum Ausdrucken</a><a class="btn" href="<?= h($kunde) ?>">Einwilligung eintragen</a></div></section>
        <?php else: ?>
            <section class="card"><h2>1. Kunde kontaktieren</h2>
                <p>Erlaubt per <?= h(implode(', ', $v['ways'])) ?> seit <?= h(de_date($v['consent_date'])) ?>.</p>
                <?php if (array_intersect(['E-Mail', 'SMS'], $v['ways'])): ?><textarea rows="14" readonly aria-label="Text der Nachricht" id="text"><?= "\n" . h($text) ?></textarea><?php endif ?>
                <div class="buttons">
                    <?php foreach ($v['ways'] as $w): ?>
                        <?php if ($w === 'E-Mail' && $v['email'] !== ''): ?><a class="btn primary" href="mailto:<?= h(str_replace('%40', '@', rawurlencode($v['email'])) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($crlf)) ?>">E-Mail öffnen</a>
                        <?php elseif ($w === 'Telefon' && $num !== ''): ?><a class="btn" href="tel:<?= h($num) ?>">Anrufen: <?= h($v['mobile'] ?: $v['phone']) ?></a>
                        <?php elseif ($w === 'SMS' && $v['mobile'] !== ''): ?><a class="btn touch" href="sms:<?= h($num) ?>?&amp;body=<?= h(rawurlencode($text)) ?>">SMS öffnen</a>
                        <?php else: ?><a class="btn" href="<?= h($kunde) ?>"><?= $w === 'E-Mail' ? 'E-Mail-Adresse' : ($w === 'SMS' ? 'Mobilnummer' : 'Telefonnummer') ?> fehlt: ergänzen</a><?php endif ?>
                    <?php endforeach ?>
                    <?php if (array_intersect(['E-Mail', 'SMS'], $v['ways'])): ?><button class="btn" type="button" data-copy="#text">Text kopieren</button><?php endif ?>
                </div></section>
            <section class="card"><h2>2. Danach hier vermerken</h2><p>So wird niemand doppelt erinnert.</p>
                <form method="post" action="<?= h(url('erinnerung', ['id' => $id])) ?>" class="buttons"><?= csrf_field() ?>
                    <?php foreach ($v['ways'] as $w): ?><button class="btn" name="weg" value="<?= h($w) ?>">Erinnert per <?= h($w) ?></button><?php endforeach ?></form></section>
        <?php endif ?>
        <?php if ($sent): ?><h2>Bisherige Erinnerungen</h2><div class="card list"><?php foreach ($sent as $r): ?>
            <div class="row"><span class="grow"><?= h(de_date($r['at'])) ?> per <?= h($r['way']) ?></span><small><?= h($r['name'] ?? '–') ?></small></div><?php endforeach ?></div><?php endif;
    }, 'termine');
}
