<?php
declare(strict_types=1);

function redirect(string $to, int $status = 303): never
{
    header("Location: $to", true, $status);
    exit;
}

function post(string $k): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(str_replace("\r\n", "\n", $v)) : '';
}

function not_found(): never
{
    http_response_code(404);
    render('message', ['title' => t('notfound_title'), 'text' => t('notfound'), 'noindex' => true]);
    exit;
}

/** Gleiche Seite in allen Sprachen; $path bekommt das Sprachkürzel. */
function alternates(callable $path): array
{
    $out = [];
    foreach (languages() as $l) {
        $out[$l] = $path($l);
    }
    return $out;
}

function breadcrumb(array $items): array
{
    $list = [];
    foreach ($items as $i => [$name, $path]) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => base_url() . $path];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function dispatch(): void
{
    $method = $_SERVER['REQUEST_METHOD'];
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($method === 'POST' && !same_origin_post()) {
        http_response_code(403);
        exit('Anfrage abgelehnt: Herkunft stimmt nicht.');
    }
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        http_response_code(405);
        exit;
    }
    switch ($path) {
        case '/robots.txt':
            header('Content-Type: text/plain; charset=utf-8');
            echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\n\nSitemap: " . base_url() . "/sitemap.xml\n";
            return;
        case '/sitemap.xml':
            sitemap();
            return;
        case '/feed.xml':
            feed();
            return;
        case '/cron':
            cron();
            return;
        case '/api/spots':
            api_spots($method);
            return;
        case '/api/progress':
            api_progress($method);
            return;
    }
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        admin_dispatch($method, $path);
        return;
    }
    if (preg_match('~^/([a-z]{2})(/.*)?$~', $path, $m) && $m[1] !== 'de' && in_array($m[1], languages(), true)) {
        if (!isset($m[2])) {
            redirect("$path/", 301);
        }
        lang($m[1]);
        $path = $m[2];
    }
    if ($path !== '/' && str_ends_with($path, '/')) {
        redirect(url('/' . trim($path, '/')), 301);
    }
    $seg = explode('/', trim($path, '/'));
    if ($path === '/') {
        page_home();
    } elseif ($path === '/' . t('map_slug')) {
        page_map();
    } elseif ($path === '/search') {
        page_search();
    } elseif ($seg[0] === 'login' && count($seg) <= 2) {
        page_login($method, $seg[1] ?? null);
    } elseif ($path === '/account') {
        page_account($method);
    } elseif ($path === '/impressum' || $path === '/datenschutz') {
        page_legal(ltrim($path, '/'));
    } else {
        foreach (CATEGORIES as $c) {
            if (cat($c)['slug'] === $seg[0] && count($seg) <= 2) {
                isset($seg[1]) ? page_entry($c, $seg[1]) : page_category($c);
                return;
            }
        }
        not_found();
    }
}

function page_home(): void
{
    $ids = array_fill_keys(CATEGORIES, []);
    foreach (entries() as $en) {
        $ids[$en['category']][] = $en['id'];
    }
    render('home', [
        'title' => t('home_title'), 'desc' => t('home_desc'), 'ids' => $ids,
        'spots' => count(map_spots(null)),
        'newest' => entries('1', [], 'e.created_at DESC, e.id LIMIT 6'),
        'alts' => alternates(fn($l) => url('/', $l)),
        'jsonld' => [['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => config('site_name'),
            'url' => base_url() . url('/'), 'inLanguage' => lang()]],
    ]);
}

function page_category(string $c): void
{
    $rows = entries('e.category = ?', [$c]);
    $info = cat($c);
    $items = [];
    foreach ($rows as $i => $en) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $en['title'], 'url' => base_url() . entry_url($en)];
    }
    render('category', [
        'title' => $info['title'], 'desc' => $info['desc'], 'c' => $c, 'info' => $info, 'rows' => $rows,
        'alts' => alternates(fn($l) => cat_url($c, $l)), 'noindex' => !$rows,
        'jsonld' => [breadcrumb([[t('home'), url('/')], [$info['name'], cat_url($c)]]),
            ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $info['title'], 'itemListElement' => $items]],
    ]);
}

function page_entry(string $c, string $slug): void
{
    $en = entries('e.category = ? AND e.slug = ?', [$c, $slug])[0] ?? null;
    if (!$en) {
        // In eine andere Kategorie verschoben? Dann alte Adresse weiterleiten.
        $moved = entry_by_slug_anywhere($slug);
        $moved ? redirect(entry_url($moved), 301) : not_found();
    }
    $info = cat($c);
    $desc = ($en['location'] !== '' ? t('where') . ': ' . $en['location'] . '. ' : '') . str_replace("\n", ' ', $en['body']);
    render('entry', [
        'title' => $en['title'] . ' – GTA 6 ' . $info['name'], 'desc' => mb_strimwidth($desc, 0, 157, '…'),
        'en' => $en, 'info' => $info, 'noindex' => is_thin($en), 'ogtype' => 'article',
        'more' => entries('e.category = ? AND e.id <> ?', [$c, $en['id']], 'abs(e.id - ' . (int) $en['id'] . ') LIMIT 5'),
        'alts' => entry_alternates((int) $en['id']),
        'jsonld' => [breadcrumb([[t('home'), url('/')], [$info['name'], cat_url($c)], [$en['title'], entry_url($en)]]),
            ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $en['title'], 'inLanguage' => lang(),
                'datePublished' => $en['created_at'], 'dateModified' => $en['updated_at'],
                'mainEntityOfPage' => base_url() . entry_url($en), 'image' => base_url() . '/assets/og.png',
                'author' => ['@type' => 'Organization', 'name' => config('site_name'), 'url' => base_url()],
                'about' => ['@type' => 'VideoGame', 'name' => 'Grand Theft Auto VI']]],
    ]);
}

function page_search(): void
{
    $q = $_GET['q'] ?? '';
    $q = is_string($q) && mb_check_encoding($q, 'UTF-8') ? mb_substr(trim($q), 0, 80) : '';
    $rows = [];
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $rows = entries("e.title LIKE ?1 ESCAPE '\\' OR e.body LIKE ?1 ESCAPE '\\' OR e.location LIKE ?1 ESCAPE '\\' OR e.unlock LIKE ?1 ESCAPE '\\'",
            [$like], 'e.category, e.id');
    }
    render('search', ['title' => $q === '' ? t('search') : t('search_title', ['q' => $q]), 'q' => $q, 'rows' => $rows, 'noindex' => true,
        'switch' => alternates(fn($l) => url('/search', $l) . '?q=' . rawurlencode($q))]);
}

function page_login(string $method, ?string $token): void
{
    header('X-Robots-Tag: noindex');
    // Wer von der Karte kommt, landet nach der Anmeldung wieder dort.
    $next = ($_GET['next'] ?? '') === 'map' || post('next') === 'map' ? 'map' : '';
    $base = ['noindex' => true, 'next' => $next, 'switch' => alternates(fn($l) => url('/login', $l) . ($next ? '?next=map' : ''))];
    if ($token !== null) {
        // Der Link allein meldet noch nicht an: Virenscanner in Postfächern rufen Links vorab auf und würden ihn verbrauchen.
        if ($method === 'POST' && ($email = redeem_token($token)) !== null) {
            redirect($next ? map_url() . '?add=1' : (in_array($email, admin_emails(), true) ? '/admin' : url('/')));
        }
        $ok = $method === 'GET' && token_valid($token);
        http_response_code($ok ? 200 : 410);
        render('login', $base + ['title' => $ok ? t('confirm_title') : t('login'), 'state' => $ok ? 'confirm' : 'form', 'error' => $ok ? '' : t('link_bad')]);
        return;
    }
    if (current_user()) {
        redirect($next ? map_url() . '?add=1' : url('/account'));
    }
    if ($method === 'POST') {
        $email = strtolower(post('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            http_response_code(422);
            render('login', $base + ['title' => t('login'), 'state' => 'form', 'error' => t('email_bad'), 'email' => $email]);
            return;
        }
        try {
            request_login($email, lang(), $next);
        } catch (Throwable $e) {
            error_log('Login-Mail: ' . $e->getMessage());
            http_response_code(503);
            render('login', $base + ['title' => t('login'), 'state' => 'form', 'error' => t('mail_fail'), 'email' => $email]);
            return;
        }
        render('login', $base + ['title' => t('sent_title'), 'state' => 'sent']);
        return;
    }
    render('login', $base + ['title' => t('login'), 'state' => 'form']);
}

function page_account(string $method): void
{
    $user = current_user();
    if (!$user) {
        redirect(url('/login'));
    }
    if ($method === 'POST') {
        if (post('do') === 'delete') {
            q("DELETE FROM spots WHERE user_id = ? AND status <> 'online'", [$user['id']]);
            q('DELETE FROM users WHERE id = ?', [$user['id']]);
        }
        logout();
        header('Clear-Site-Data: "storage"');
        redirect(url('/'));
    }
    render('account', ['title' => t('account'), 'user' => $user, 'noindex' => true,
        'switch' => alternates(fn($l) => url('/account', $l))]);
}

function page_legal(string $which): void
{
    $text = setting($which, $which === 'datenschutz' ? require ROOT . '/seed/privacy.php' : '');
    render('legal', ['title' => t($which === 'impressum' ? 'imprint' : 'privacy'), 'text' => $text, 'noindex' => true,
        'switch' => alternates(fn($l) => url("/$which", $l))]);
}

function api_progress(string $method): void
{
    header('Content-Type: application/json');
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo '{"error":"login"}';
        return;
    }
    if ($method === 'POST') {
        $in = json_decode((string) file_get_contents('php://input', length: 100_000), true);
        $ids = array_filter(array_slice((array) ($in['ids'] ?? []), 0, 5000), 'is_int');
        db()->beginTransaction();
        foreach ($ids as $id) {
            q(($in['done'] ?? false) === true
                ? 'INSERT OR IGNORE INTO progress SELECT ?, id FROM entries WHERE id = ?'
                : 'DELETE FROM progress WHERE user_id = ? AND entry_id = ?', [$user['id'], $id]);
        }
        db()->commit();
    }
    echo json_encode(['ids' => array_map('intval', q('SELECT entry_id FROM progress WHERE user_id = ?', [$user['id']])->fetchAll(PDO::FETCH_COLUMN))]);
}

function sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $groups = [[alternates(fn($l) => url('/', $l)), null], [alternates(fn($l) => map_url($l)), null]];
    foreach (CATEGORIES as $c) {
        $last = q('SELECT MAX(updated_at) FROM entries WHERE published = 1 AND category = ?', [$c])->fetchColumn();
        if ($last) {
            $groups[] = [alternates(fn($l) => cat_url($c, $l)), $last];
        }
    }
    $byId = [];
    foreach (languages() as $l) {
        foreach (entries('1', [], 'e.id', $l) as $en) {
            if (is_thin($en)) {
                continue;
            }
            $byId[$en['id']][0][$l] = entry_url($en, $l);
            $byId[$en['id']][1] = $en['updated_at'];
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n",
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', "\n";
    foreach (array_merge($groups, $byId) as [$alts, $last]) {
        foreach ($alts as $p) {
            echo '<url><loc>', e(base_url() . $p), '</loc>', $last ? "<lastmod>$last</lastmod>" : '';
            foreach ($alts as $l => $a) {
                echo '<xhtml:link rel="alternate" hreflang="', $l, '" href="', e(base_url() . $a), '"/>';
            }
            echo "</url>\n";
        }
    }
    echo '</urlset>';
}

function feed(): void
{
    header('Content-Type: application/rss+xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n<rss version=\"2.0\"><channel><title>", e(config('site_name') . ': ' . t('home_h1')),
        '</title><link>', e(base_url()), '/</link><description>', e(t('home_desc')), '</description><language>de</language>';
    foreach (entries('1', [], 'e.created_at DESC, e.id DESC LIMIT 30') as $en) {
        $u = e(base_url() . entry_url($en));
        echo "\n<item><title>", e($en['title']), "</title><link>$u</link><guid>$u</guid><pubDate>",
            date(DATE_RSS, strtotime($en['created_at'])), '</pubDate><description>', e($en['body']), '</description></item>';
    }
    echo '</channel></rss>';
}

function cron(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    if (config('cron_key') === '' || !hash_equals(config('cron_key'), (string) ($_GET['key'] ?? ''))) {
        http_response_code(403);
        echo "Schlüssel fehlt oder ist falsch.\n";
        return;
    }
    set_time_limit(300);
    $r = run_scan();
    echo implode("\n", $r['log']), "\n", translate_missing(20)['message'], "\n";
}
