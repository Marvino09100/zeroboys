<?php
declare(strict_types=1);

// Vormerkungen: Arbeiten und Erinnerungen ohne festen Termin.
// Wird daraus ein Termin, gilt die Vormerkung als erledigt. Fällt der Termin aus, öffnen Auslöser in db.php sie wieder.

const TODO_SQL = 'SELECT t.*, c.first_name, c.last_name, c.company, c.phone, c.mobile, v.make, v.model, v.plate, a.date AS planned, a.status AS planned_status
    FROM todos t
    LEFT JOIN customers c ON c.id = t.customer_id LEFT JOIN vehicles v ON v.id = t.vehicle_id LEFT JOIN appointments a ON a.id = t.appointment_id';

/** Offene Vormerkungen, zuerst die mit Frist. */
function open_todos(string $column = '', int $id = 0): array
{
    return rows(TODO_SQL . ' WHERE t.done_at IS NULL' . ($column !== '' ? " AND t.$column = " . $id : '') . " ORDER BY t.due = '', t.due, t.id");
}

function todo_tag(array $t): string
{
    if ($t['done_at'] !== null) {
        return '<span class="tag">' . ($t['planned'] ? 'Termin ' . h(de_date($t['planned'])) : 'Erledigt') . '</span>';
    }
    if ($t['due'] === '') {
        return '';
    }
    $class = $t['due'] < date('Y-m-d') ? ' late' : ($t['due'] <= date('Y-m-d', strtotime('+7 days')) ? ' soon' : '');
    return '<span class="tag' . $class . '">bis ' . h(de_date($t['due'])) . '</span>';
}

function todo_list(array $list): void
{ ?>
    <div class="card list todos">
        <?php foreach ($list as $t): ?>
            <a class="row" href="<?= h(url('vormerkung', ['id' => $t['id']])) ?>">
                <span class="grow"><strong><?= h($t['title']) ?></strong><?php if ($who = array_filter([appointment_who($t), appointment_car($t)])): ?><br><small><?= h(implode(' · ', $who)) ?></small><?php endif ?></span>
                <?= plate((string) $t['plate']) ?><?php if ($tag = todo_tag($t)): ?><span class="tags"><?= $tag ?></span><?php endif ?>
            </a>
        <?php endforeach ?>
    </div>
<?php }

function page_vormerkungen(): void
{
    $open = open_todos();
    $done = rows(TODO_SQL . ' WHERE t.done_at IS NOT NULL ORDER BY t.done_at DESC, t.id DESC LIMIT 30');
    render('Vorgemerkt', function () use ($open, $done) {
        crumbs(['Termine' => url('termine'), 'Vorgemerkt' => null]); ?>
        <div class="head"><h1>Vorgemerkt</h1><button class="btn deskonly" type="button" data-print>Drucken</button><a class="btn primary" href="<?= h(url('formular', ['typ' => 'vormerkung'])) ?>">+ Vormerken</a></div>
        <p>Arbeiten und Erinnerungen, für die es noch keinen festen Termin gibt.</p>
        <?php $open ? todo_list($open) : print('<p class="empty">Derzeit ist nichts vorgemerkt.</p>');
        if ($done): ?><h2>Zuletzt erledigt</h2><?php todo_list($done);
        endif;
    }, 'termine');
}

function page_vormerkung(): void
{
    $t = row(TODO_SQL . ' WHERE t.id = ?', [get_id()]) ?? fail(404, 'Diese Vormerkung existiert nicht oder wurde gelöscht.');
    $id = (int) $t['id'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $done = post('aktion') === 'erledigt';
        if (!$done && post('aktion') !== 'offen') {
            fail(422, 'Unbekannte Aktion.');
        }
        if ($done !== ($t['done_at'] !== null)) {
            q('UPDATE todos SET done_at = ?, appointment_id = NULL, version = version + 1, updated_at = ?, updated_by = ? WHERE id = ?', [$done ? now() : null, now(), current_user()['id'], $id]);
            audit($done ? 'Vormerkung: Erledigt' : 'Vormerkung: Wieder offen', 'vormerkung', $id);
        }
        flash($done ? 'Als erledigt markiert.' : 'Die Vormerkung ist wieder offen.');
        redirect($done ? url('vormerkungen') : url('vormerkung', ['id' => $id]));
    }
    render($t['title'], function () use ($t, $id) {
        $tel = fn (?string $n) => $n ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $n)) . '">' . h($n) . '</a>' : '';
        $open = $t['done_at'] === null;
        crumbs(['Termine' => url('termine'), 'Vorgemerkt' => url('vormerkungen'), $t['title'] => null]); ?>
        <div class="head"><h1><?= h($t['title']) ?> <?= todo_tag($t) ?></h1><?php actions('vormerkung', $t) ?></div>
        <section class="card">
            <?php details([
                'Kunde' => $t['customer_id'] ? '<a href="' . h(url('kunde', ['id' => $t['customer_id']])) . '">' . h(customer_name($t)) . '</a>' : h($t['guest']),
                'Fahrzeug' => $t['vehicle_id'] ? '<a href="' . h(url('fahrzeug', ['id' => $t['vehicle_id']])) . '">' . h(appointment_car($t)) . '</a> ' . plate($t['plate']) : '',
                'Telefon' => $tel($t['phone']), 'Mobil' => $tel($t['mobile']),
                'Spätestens bis' => h(de_date($t['due'])),
                'Termin' => $t['planned'] ? '<a href="' . h(url('termin', ['id' => $t['appointment_id']])) . '">' . h(weekday($t['planned']) . ', ' . de_date($t['planned'])) . '</a>' . ($t['planned_status'] !== 'Geplant' ? ' (' . h(mb_strtolower($t['planned_status'])) . ')' : '') : '',
                'Erledigt am' => $open || $t['planned'] ? '' : h(de_date($t['done_at'])),
                'Vorgemerkt am' => h(de_date($t['created_at'])),
                'Notizen' => text($t['notes']),
            ]); ?>
        </section>
        <div class="buttons stack">
            <?php if ($open): ?><a class="btn primary" href="<?= h(url('formular', ['typ' => 'termin', 'vormerkung' => $id])) ?>">Termin festlegen</a><?php endif ?>
            <?php if ($open || !$t['planned']): ?><form method="post" action="<?= h(url('vormerkung', ['id' => $id])) ?>"><?= csrf_field() ?><button class="btn" name="aktion" value="<?= $open ? 'erledigt' : 'offen' ?>"><?= $open ? 'Erledigt' : 'Wieder öffnen' ?></button></form><?php endif ?>
        </div>
        <?= meta_line($t);
    }, 'termine');
}
