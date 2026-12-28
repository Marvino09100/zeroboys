<?php
declare(strict_types=1);

/** Gibt Text sicher in HTML aus. */
function h(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $k): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(str_replace("\0", '', $v)) : '';
}

function get(string $k): string
{
    $v = $_GET[$k] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(str_replace("\0", '', $v)) : '';
}

function get_id(string $k = 'id'): int
{
    return ctype_digit(get($k)) ? (int) get($k) : 0;
}

/** Passwörter werden bewusst nicht getrimmt. */
function post_raw(string $k): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? $v : '';
}

function url(string $page, array $params = []): string
{
    return '?' . http_build_query(['p' => $page] + $params);
}

function redirect(string $url): never
{
    header('Location: ' . strtok($_SERVER['SCRIPT_NAME'], '?') . $url, true, 303);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function fail(int $code, string $msg): never
{
    http_response_code($code);
    render('Hinweis', function () use ($msg) { ?>
        <div class="card narrow"><h1>Das hat nicht geklappt</h1><p><?= h($msg) ?></p>
        <p><a class="btn" href="<?= h(url('start')) ?>">Zur Startseite</a></p></div>
    <?php });
    exit;
}

function customer_name(array $c): string
{
    $person = trim($c['first_name'] . ' ' . $c['last_name']);
    if ($c['company'] === '') {
        return $person;
    }
    return $person === '' ? $c['company'] : "{$c['company']} ($person)";
}

function de_date(?string $d): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime(strlen($d) === 7 ? "$d-01" : $d);
    return date(match (strlen($d)) { 7 => 'm/Y', 10 => 'd.m.Y', default => 'd.m.Y H:i' }, $t);
}

function de_km(mixed $km): string
{
    return $km === null || $km === '' ? '' : number_format((int) $km, 0, ',', '.') . ' km';
}

function plate(string $p): string
{
    return $p === '' ? '' : '<span class="plate">' . h($p) . '</span>';
}

/** Zeigt Text mit Zeilenumbrüchen. */
function text(string $s): string
{
    return nl2br(h($s), false);
}

/** LIKE-Muster, in dem % und _ aus der Eingabe keine Sonderbedeutung haben. */
function like(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}

/** Jedes Suchwort muss in einem der Felder vorkommen. Gibt [SQL, Parameter] zurück. */
function search_where(string $expr, string $query): array
{
    $sql = [];
    $par = [];
    foreach (array_slice(preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY), 0, 8) as $word) {
        $or = [fold($word)];
        $make = car_makes()[car_key($word)] ?? ''; // „vw“ findet auch Volkswagen
        if ($make !== '' && !str_contains(fold($make), $or[0])) {
            $or[] = fold($make);
        }
        $sql[] = '(' . implode(' OR ', array_fill(0, count($or), "fold($expr) LIKE ? ESCAPE '\\'")) . ')';
        array_push($par, ...array_map('like', $or));
    }
    return [$sql ? implode(' AND ', $sql) : '1', $par];
}

const PER_PAGE = 40;

function page_nr(): int
{
    return min(100000, max(1, get_id('seite')));
}

function pager(string $page, array $params, int $total): void
{
    $pages = (int) ceil($total / PER_PAGE);
    if ($pages < 2) {
        return;
    }
    $nr = page_nr();
    echo '<nav class="pager" aria-label="Seiten">';
    echo $nr > 1 ? '<a class="btn" href="' . h(url($page, $params + ['seite' => $nr - 1])) . '">Zurück</a>' : '<span></span>';
    echo "<span>Seite $nr von $pages</span>";
    echo $nr < $pages ? '<a class="btn" href="' . h(url($page, $params + ['seite' => $nr + 1])) . '">Weiter</a>' : '<span></span>';
    echo '</nav>';
}

/** Suchfeld mit Live-Suche. Funktioniert auch ohne JavaScript mit der Eingabetaste. */
function search_box(string $page, string $q, string $placeholder): void
{ ?>
    <form class="search" method="get" action="" role="search" data-live="#treffer">
        <input type="hidden" name="p" value="<?= h($page) ?>">
        <input type="search" name="q" value="<?= h($q) ?>" placeholder="<?= h($placeholder) ?>" aria-label="Suche" autocomplete="off" maxlength="200" enterkeyhint="search" autocapitalize="none">
        <button class="btn">Suchen</button>
    </form>
<?php }

function meta_line(array $r): string
{
    $by = $r['updated_by'] ? val('SELECT name FROM users WHERE id = ?', [$r['updated_by']]) : '';
    return '<p class="meta">Zuletzt geändert am ' . h(de_date($r['updated_at'])) . ($by ? ' von ' . h($by) : '') . '</p>';
}

/** Gibt die Zeilen einer Detailtabelle aus und lässt leere Werte weg. */
function details(array $pairs): void
{
    echo '<dl class="details">';
    foreach ($pairs as $label => $html) {
        if ($html !== '' && $html !== null) {
            $long = mb_strlen(html_entity_decode(strip_tags($html))) > 16; // am Handy über die volle Breite
            echo '<div' . ($long ? ' class="long"' : '') . '><dt>' . h($label) . '</dt><dd>' . $html . '</dd></div>';
        }
    }
    echo '</dl>';
}

function crumbs(array $items): void
{
    echo '<nav class="crumbs" aria-label="Pfad">';
    foreach ($items as $label => $url) {
        echo $url ? '<a href="' . h($url) . '">' . h($label) . '</a><span aria-hidden="true">/</span>' : '<span>' . h($label) . '</span>';
    }
    echo '</nav>';
}

/** Schlichte Symbole für das Menü, vor allem für die Handy-Navigation. */
function icon(string $name): string
{
    $d = [
        'start' => 'M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5',
        'termine' => 'M4 6h16v15H4zM4 10.5h16M8.5 3v5M15.5 3v5M8 14.5h3M13 14.5h3M8 18h3',
        'kunden' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4.5 3.5-6.5 8-6.5s8 2 8 6.5',
        'resets' => 'M20 11a8 8 0 1 0-2.3 6.5M20 4v7h-7',
        'tipps' => 'M9 18h6M10 21.5h4M12 2.5a6.5 6.5 0 0 0-3.8 11.8c.6.5.8 1 .8 1.7h6c0-.7.2-1.2.8-1.7A6.5 6.5 0 0 0 12 2.5z',
        'statistik' => 'M4 3v18h17M8.5 17v-5M13 17V7M17.5 17v-8',
        'verwaltung' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM9 19.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
        'konto' => 'M12 21.5a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19zM12 12.5a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4zM6 19c1-3 3.3-4 6-4s5 1 6 4',
    ][$name];
    return '<svg class="icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
}

function asset(string $f): string
{
    return "assets/$f?v=" . filemtime(dirname(__DIR__) . "/public/assets/$f");
}

function render(string $title, callable $body, string $active = ''): void
{
    $u = current_user();
    if ($u && !account_ready($u)) {
        $u = null; // Bis Passwort und zweiter Faktor stehen, keine Navigation
    }
    $shop = setting('shop', 'Werkstatt');
    $nav = ['start' => 'Start', 'termine' => 'Termine', 'kunden' => 'Kunden', 'resets' => 'Service-Reset', 'tipps' => 'Tipps & Tricks', 'statistik' => 'Statistik'];
    if (is_admin()) {
        $nav['verwaltung'] = 'Verwaltung';
    }
    ?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#17303b">
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-mobile-web-app-title" content="Werkstatt">
    <link rel="apple-touch-icon" href="assets/icon-180.png">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($title) ?> · <?= h($shop) ?></title>
    <link rel="stylesheet" href="<?= h(asset('app.css')) ?>">
    <link rel="icon" href="assets/icon.png">
    <link rel="manifest" href="manifest.webmanifest">
    <script src="<?= h(asset('app.js')) ?>" defer></script>
</head>
<body class="<?= $u ? 'app' : 'plain' ?>">
<?php if ($u): ?>
    <a class="skip" href="#inhalt">Zum Inhalt</a>
    <header class="side">
        <a class="brand" href="<?= h(url('start')) ?>"><img src="assets/icon.png" alt="" width="36" height="36"><span><?= h($shop) ?></span></a>
        <nav aria-label="Hauptmenü">
            <?php foreach ($nav as $p => $label): ?>
                <a class="to-<?= $p ?>" href="<?= h(url($p)) ?>"<?= $p === $active ? ' aria-current="page"' : '' ?>><?= icon($p) ?><span><?= h($label) ?></span></a>
            <?php endforeach ?>
        </nav>
        <div class="user">
            <strong><?= h($u['name']) ?></strong><a href="<?= h(url('fernseher')) ?>"><u>Fernseher</u></a><a href="<?= h(url('rechtliches')) ?>"><u>Rechtliche Dokumente</u></a><a href="<?= h(url('sicherheit')) ?>"><u>Anmeldung & Sicherheit</u></a><a href="<?= h(url('passwort')) ?>"><u>Passwort ändern</u></a>
            <form method="post" action="<?= h(url('abmelden')) ?>"><?= csrf_field() ?><button class="link">Abmelden</button></form>
        </div>
        <details class="account">
            <summary aria-label="Konto"><?= icon('konto') ?></summary>
            <div>
                <strong><?= h($u['name']) ?></strong>
                <a href="<?= h(url('statistik')) ?>">Statistik</a>
                <a href="<?= h(url('fernseher')) ?>">Fernseher</a>
                <?php if (is_admin()): ?><a href="<?= h(url('verwaltung')) ?>">Verwaltung</a><?php endif ?>
                <a href="<?= h(url('rechtliches')) ?>">Rechtliche Dokumente</a>
                <a href="<?= h(url('sicherheit')) ?>">Anmeldung & Sicherheit</a>
                <a href="<?= h(url('passwort')) ?>">Passwort ändern</a>
                <form method="post" action="<?= h(url('abmelden')) ?>"><?= csrf_field() ?><button class="link">Abmelden</button></form>
            </div>
        </details>
    </header>
<?php endif ?>
<main id="inhalt">
    <?php foreach ($_SESSION['flash'] ?? [] as [$type, $msg]): ?>
        <p class="flash <?= h($type) ?>" role="status"><?= h($msg) ?></p>
    <?php endforeach; unset($_SESSION['flash']); ?>
    <?php $body() ?>
</main>
</body>
</html>
<?php }
