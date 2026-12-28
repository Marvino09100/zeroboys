<?php
declare(strict_types=1);

// Statistik: Arbeiten, Termine und Kunden der ganzen Werkstatt je Jahr sowie die Antworten auf Termine.
// Grundlage sind die Tabellen stat_*, die Auslöser in db.php (Schritt 13) aktuell halten.
// Bewusst keine Auswertung, wer wie viele Arbeiten einträgt.

/** Anzahl je Schlüssel, z. B. je Monat oder Art. */
function counts(string $sql, array $params): array
{
    return array_map('intval', array_column(rows($sql, $params), 'n', 'k'));
}

/** Säulen je Monat. Die Zahl steht an jeder Säule, deshalb braucht es keine Achse. */
function month_chart(string $title, array $n, string $unit): void
{
    $max = max(1, ...array_values($n) ?: [1]); ?>
    <section class="card chart"><h2><?= h($title) ?></h2>
        <ol class="cols"><?php foreach (MONTHS as $i => $name): $x = $n[sprintf('%02d', $i + 1)] ?? 0; $height = $x ? max(3, (int) round($x / $max * 120)) : 0; ?>
            <li title="<?= h("$name: " . number_format($x, 0, ',', '.') . " $unit") ?>"><b<?= $x ? '' : ' class="zero"' ?>><?= number_format($x, 0, ',', '.') ?></b><svg width="100%" height="120" aria-hidden="true"><rect y="<?= 120 - $height ?>" width="100%" height="<?= $height ? $height + 6 : 0 ?>" rx="4"/></svg><span><abbr title="<?= h($name) ?>"><?= h(mb_substr($name, 0, 1)) ?><i><?= h(mb_substr($name, 1, 2)) ?></i></abbr></span></li><?php endforeach ?></ol></section>
<?php }

/** Waagerechte Balken. Ab dem neunten Eintrag zusammengefasst. */
function bar_list(string $title, array $n, bool $sort = true): void
{
    if ($sort) {
        arsort($n);
        if (count($n) > 9) {
            $n = array_slice($n, 0, 8, true) + ['Weitere' => array_sum(array_slice($n, 8))];
        }
    }
    $sum = array_sum($n);
    $max = max(1, ...array_values($n) ?: [1]); ?>
    <section class="card chart"><h2><?= h($title) ?></h2>
        <?php if (!$sum): ?><p class="hint">Noch keine Daten.</p><?php else: ?><ol class="bars"><?php foreach ($n as $k => $x): $share = round($x / $sum * 100); ?>
            <li title="<?= h("$k: " . number_format($x, 0, ',', '.') . " ($share %)") ?>"><span><?= h((string) $k) ?></span><svg width="100%" height="14" aria-hidden="true"><rect width="<?= round($x / $max * 100, 1) ?>%" height="14" rx="4"/></svg><b><?= number_format($x, 0, ',', '.') ?></b></li><?php endforeach ?></ol><?php endif ?></section>
<?php }

/** Antworten je Person auf Termine, die andere angelegt haben. Mitarbeiter sehen nur die eigenen Zahlen. */
function answer_stats(string $year): array
{
    $since = max("$year-01-01", setting('attendance_since', '2000-01-01'), date('Y-m-d', strtotime('-3 years')));
    return rows("SELECT u.name, COUNT(a.id) AS total, COALESCE(SUM(t.answer = 1), 0) AS yes, COALESCE(SUM(t.answer = 0), 0) AS no
        FROM users u LEFT JOIN stat_dates a ON a.date BETWEEN max(?, substr(u.created_at, 1, 10)) AND ? AND a.status <> 'Abgesagt' AND a.creator IS NOT u.id
        LEFT JOIN stat_answers t ON t.appointment_id = a.id AND t.user_id = u.id AND t.slot = a.slot
        WHERE u.active = 1 AND u.attends = 1" . (can_manage() ? '' : ' AND u.id = ' . (int) current_user()['id']) . ' GROUP BY u.id ORDER BY fold(u.name)', [$since, "$year-12-31"]);
}

function page_statistik(): void
{
    $now = (int) date('Y');
    $y = ctype_digit(get('jahr')) && (int) get('jahr') >= 2000 && (int) get('jahr') <= $now ? (int) get('jahr') : $now;
    // Beim laufenden Jahr mit demselben Zeitraum des Vorjahres vergleichen, sonst wirkt jedes Jahr zunächst schlecht
    $key = function (int $year) use ($y, $now): array {
        $par = ["$year-01-01", "$year-" . ($y === $now ? date('m-d') : '12-31')];
        return [
            'Eingetragene Arbeiten' => (int) val('SELECT COUNT(*) FROM stat_work WHERE date BETWEEN ? AND ?', $par),
            'Bearbeitete Fahrzeuge' => (int) val('SELECT COUNT(DISTINCT car) FROM stat_work WHERE date BETWEEN ? AND ?', $par),
            'Termine' => (int) val("SELECT COUNT(*) FROM stat_dates WHERE status <> 'Abgesagt' AND date BETWEEN ? AND ?", $par),
            'Neue Kunden' => (int) val('SELECT COUNT(*) FROM stat_customers WHERE date BETWEEN ? AND ?', $par),
        ];
    };
    [$this_year, $before] = [$key($y), $key($y - 1)];
    $par = ["$y-01-01", "$y-12-31"];
    $work = counts('SELECT substr(date, 6, 2) AS k, COUNT(*) AS n FROM stat_work WHERE date BETWEEN ? AND ? GROUP BY k', $par);
    $dates = counts("SELECT substr(date, 6, 2) AS k, COUNT(*) AS n FROM stat_dates WHERE status <> 'Abgesagt' AND date BETWEEN ? AND ? GROUP BY k", $par);
    $kinds = counts('SELECT kind AS k, COUNT(*) AS n FROM stat_work WHERE date BETWEEN ? AND ? GROUP BY k', $par);
    $makes = counts('SELECT make AS k, COUNT(*) AS n FROM stat_work WHERE date BETWEEN ? AND ? GROUP BY fold(make)', $par);
    $status = counts('SELECT status AS k, COUNT(*) AS n FROM stat_dates WHERE date BETWEEN ? AND ? GROUP BY k', $par);
    $dow = counts("SELECT strftime('%w', date) AS k, COUNT(*) AS n FROM stat_dates WHERE status <> 'Abgesagt' AND date BETWEEN ? AND ? GROUP BY k", $par);
    $days = [];
    foreach (WEEKDAYS as $i => $name) {
        $n = $dow[($i + 1) % 7] ?? 0;
        if ($i < 5 || $n) { // Wochenende nur, wenn dort Termine liegen
            $days[$name] = $n;
        }
    }
    $answers = answer_stats((string) $y);
    render('Statistik', function () use ($y, $now, $this_year, $before, $work, $dates, $kinds, $makes, $status, $days, $answers) { ?>
        <div class="head"><h1>Statistik</h1><button class="btn deskonly" type="button" data-print>Drucken</button></div>
        <div class="calbar">
            <a class="btn" href="<?= h(url('statistik', ['jahr' => max(2000, $y - 1)])) ?>" aria-label="Vorheriges Jahr">‹</a>
            <h2><?= $y ?></h2>
            <?php if ($y < $now): ?><a class="btn" href="<?= h(url('statistik', ['jahr' => $y + 1])) ?>" aria-label="Nächstes Jahr">›</a><a class="btn" href="<?= h(url('statistik')) ?>">Aktuelles Jahr</a><?php endif ?></div>
        <div class="kpis"><?php foreach ($this_year as $label => $n): ?>
            <section class="card"><span><?= h($label) ?></span><strong><?= number_format($n, 0, ',', '.') ?></strong><small>Vorjahr<?= $y === $now ? ' bis heute' : '' ?>: <?= number_format($before[$label], 0, ',', '.') ?></small></section><?php endforeach ?></div>
        <?php if ($y === $now): ?><p class="hint">Die Zahlen oben gelten vom 1. Januar bis heute. Die Diagramme enthalten auch schon geplante Termine.</p><?php endif ?>
        <div class="charts">
            <?php month_chart('Arbeiten je Monat', $work, 'Arbeiten');
            month_chart('Termine je Monat', $dates, 'Termine');
            bar_list('Arbeiten nach Art', $kinds);
            bar_list('Arbeiten nach Hersteller', $makes);
            bar_list('Termine nach Wochentag', $days, false);
            bar_list('Termine nach Status', $status) ?>
        </div>
        <?php if ($answers): ?>
            <h2 id="antworten"><?= can_manage() ? 'Zu- und Absagen zu Terminen' : 'Meine Zu- und Absagen' ?></h2>
            <div class="card scroll"><table class="log"><thead><tr><th>Name</th><th>Termine</th><th>Zugesagt</th><th>Abgesagt</th><th>Ohne Antwort</th></tr></thead><tbody>
                <?php foreach ($answers as $a): ?><tr><td><?= h($a['name']) ?></td><td><?= (int) $a['total'] ?></td><td><?= (int) $a['yes'] ?></td><td><?= (int) $a['no'] ?></td><td><?= $a['total'] - $a['yes'] - $a['no'] ?></td></tr><?php endforeach ?>
            </tbody></table></div>
            <p class="hint">Gezählt werden Termine, die andere angelegt haben, seit es die Zu- und Absagen gibt, höchstens drei Jahre zurück. Abgesagte Termine und ausgeschlossene Benutzer zählen nicht mit.<?= can_manage() ? ' Mitarbeiter sehen hier nur ihre eigenen Zahlen.' : '' ?></p>
        <?php endif ?>
        <p class="hint">Die Statistik führt eigene Zahlen ohne Namen und Kennzeichen. Gelöschte Kunden, Fahrzeuge und Termine bleiben darin gezählt. Nur Korrekturen wirken sich aus: eine einzeln gelöschte Arbeit, ein geplanter Termin, der vor seinem Tag gelöscht wird, und Kunden oder Termine, die noch am Tag der Anlage gelöscht werden.</p>
    <?php }, 'statistik');
}
