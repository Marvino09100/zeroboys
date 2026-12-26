<?php
declare(strict_types=1);

/** Meldung für die nächste Seite. Kurzlebiges Cookie, wird beim Anzeigen gelöscht. */
function flash(?string $msg = null): string
{
    if ($msg !== null) {
        setcookie('zb_flash', $msg, ['path' => '/admin', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
        return '';
    }
    $m = $_COOKIE['zb_flash'] ?? '';
    if ($m !== '') {
        setcookie('zb_flash', '', ['expires' => 1, 'path' => '/admin']);
    }
    return is_string($m) ? $m : '';
}

function admin_dispatch(string $method, string $path): void
{
    header('X-Robots-Tag: noindex');
    $user = current_user();
    if (!$user) {
        redirect('/login');
    }
    if (!$user['admin']) {
        http_response_code(403);
        render('message', ['title' => 'Kein Zugriff', 'text' => 'Dieser Bereich ist nur für den Admin. Du bist mit einer anderen Adresse angemeldet.', 'noindex' => true]);
        return;
    }
    $post = $method === 'POST';
    $page = trim(substr($path, 6), '/');
    if ($page === '') {
        $post ? admin_queue_action() : admin_queue();
    } elseif ($page === 'scan' && $post) {
        set_time_limit(300);
        $r = run_scan();
        flash($r['new'] . ' neue Vorschläge.' . ($r['failed'] ? " {$r['failed']} Quellen nicht erreichbar, siehe Quellen." : ''));
        redirect('/admin');
    } elseif ($page === 'translate' && $post) {
        set_time_limit(300);
        flash(translate_missing(25)['message']);
        redirect('/admin/entries');
    } elseif ($page === 'entries') {
        admin_view('entries', 'Einträge', ['rows' => q('SELECT * FROM entries ORDER BY category, id')->fetchAll(), 'missing' => count(missing_translations())]);
    } elseif (preg_match('~^entry/(new|\d+)$~', $page, $m)) {
        admin_entry($post, $m[1] === 'new' ? null : (int) $m[1]);
    } elseif ($page === 'spots') {
        admin_spots();
    } elseif (preg_match('~^spot/(\d+)$~', $page, $m)) {
        admin_spot($post, (int) $m[1]);
    } elseif ($page === 'sources') {
        admin_sources($post);
    } elseif ($page === 'settings') {
        if ($post) {
            set_setting('impressum', post('impressum'));
            set_setting('datenschutz', post('datenschutz'));
            flash('Gespeichert.');
            redirect('/admin/settings');
        }
        admin_view('settings', 'Rechtstexte', ['impressum' => setting('impressum'),
            'datenschutz' => setting('datenschutz', require ROOT . '/seed/privacy.php')]);
    } else {
        not_found();
    }
}

function admin_view(string $view, string $title, array $vars): void
{
    $warn = [];
    if (config('base_url') === '') {
        $warn[] = 'base_url fehlt in config.php. Login-Links und Google brauchen die feste Adresse.';
    }
    if (setting('impressum') === '') {
        $warn[] = 'Das Impressum ist leer. Trag es unter Rechtstexte ein, bevor die Seite online geht.';
    }
    render("admin/$view", $vars + ['title' => $title, 'flash' => flash(), 'warn' => $warn,
        'openSpots' => (int) q("SELECT COUNT(*) FROM spots WHERE status = 'offen'")->fetchColumn(),
        'open' => (int) q("SELECT COUNT(*) FROM suggestions WHERE status = 'offen'")->fetchColumn()], 'admin/layout');
}

function admin_queue(): void
{
    $status = ($_GET['status'] ?? '') === 'abgelehnt' ? 'abgelehnt' : 'offen';
    admin_view('queue', 'Vorschläge', ['status' => $status, 'last' => setting('last_scan'),
        'rows' => q('SELECT * FROM suggestions WHERE status = ? ORDER BY score DESC, id DESC LIMIT 100', [$status])->fetchAll()]);
}

function admin_queue_action(): void
{
    $new = ['reject' => 'abgelehnt', 'restore' => 'offen'][post('do')] ?? null;
    if ($new) {
        q("UPDATE suggestions SET status = ? WHERE id = ? AND status <> 'freigeschaltet'", [$new, (int) post('id')]);
        flash($new === 'offen' ? 'Vorschlag ist wieder offen.' : 'Vorschlag abgelehnt.');
    }
    redirect('/admin');
}

function admin_entry(bool $post, ?int $id): void
{
    $en = $id ? (q('SELECT * FROM entries WHERE id = ?', [$id])->fetch() ?: not_found()) : null;
    $sid = (int) ($_GET['suggestion'] ?? 0);
    $sug = !$id && $sid ? (q("SELECT * FROM suggestions WHERE id = ? AND status <> 'freigeschaltet'", [$sid])->fetch() ?: null) : null;
    $errors = [];
    if ($post && post('do') === 'delete' && $id) {
        q('DELETE FROM entries WHERE id = ?', [$id]);
        flash('Eintrag gelöscht.');
        redirect('/admin/entries');
    }
    if ($post && post('do') === 'translation' && $id) {
        $l = post('lang');
        if (in_array($l, array_diff(languages(), ['de']), true) && post('title') !== '' && post('body') !== '') {
            save_translation($id, $l, ['title' => post('title'), 'body' => post('body'), 'location' => post('location'), 'unlock' => post('unlock')]);
            flash('Übersetzung gespeichert.');
        } else {
            flash('Nicht gespeichert: Titel und Beschreibung der Übersetzung dürfen nicht leer sein.');
        }
        redirect("/admin/entry/$id");
    }
    if ($post) {
        $in = [];
        foreach (['category', 'title', 'body', 'location', 'unlock', 'trust', 'sources'] as $k) {
            $in[$k] = post($k);
        }
        $in['code'] = strtoupper((string) preg_replace('/[\s,]+/', '', post('code')));
        [$in['x'], $in['y']] = map_point(post('x'), post('y')) ?? [null, null];
        $in['missable'] = (int) (post('missable') === '1');
        $in['published'] = (int) (post('published') === '1');
        if ($in['title'] === '' || mb_strlen($in['title']) > 120) {
            $errors[] = 'Der Titel fehlt oder ist länger als 120 Zeichen.';
        }
        if (mb_strlen($in['body']) < 10) {
            $errors[] = 'Die Beschreibung braucht mindestens 10 Zeichen.';
        }
        if (!in_array($in['category'], CATEGORIES, true) || !in_array($in['trust'], TRUST, true)) {
            $errors[] = 'Kategorie oder Beleglage ist ungültig.';
        }
        if ($in['code'] !== '' && !is_dpad($in['code']) && !preg_match('/^\d{2,10}$/', $in['code'])) {
            $errors[] = 'Der Code besteht aus U, D, L, R (Steuerkreuz) oder nur aus Ziffern (Tresor).';
        }
        $urls = array_values(array_filter(array_map('trim', explode("\n", $in['sources']))));
        foreach ($urls as $u) {
            if (!http_url($u)) {
                $errors[] = "Keine gültige Quelle: $u";
            }
        }
        $in['sources'] = implode("\n", $urls);
        if (!$errors) {
            $newId = save_entry($in, $id);
            if ($sug) {
                q("UPDATE suggestions SET status = 'freigeschaltet', entry_id = ? WHERE id = ?", [$newId, $sug['id']]);
            }
            $msg = $in['published'] ? 'Gespeichert und online.' : 'Als Entwurf gespeichert.';
            if ($in['published'] && config('openai_key') !== '') {
                $msg .= ' ' . translate_missing(3)['message'];
            }
            flash($msg);
            redirect($sug ? '/admin' : "/admin/entry/$newId");
        }
        $en = $in + ['id' => $id];
    }
    $en ??= ['id' => null, 'category' => $sug['category'] ?? 'easter-eggs', 'title' => '', 'body' => '', 'location' => '', 'code' => '',
        'unlock' => '', 'trust' => 'einzeln', 'missable' => 0, 'published' => 1, 'x' => null, 'y' => null, 'sources' => $sug['url'] ?? ''];
    $tr = [];
    if ($id && !$errors) {
        foreach (array_diff(languages(), ['de']) as $l) {
            $row = q('SELECT * FROM translations WHERE entry_id = ? AND lang = ?', [$id, $l])->fetch();
            $tr[$l] = $row ? $row + ['stale' => $row['source_hash'] !== source_hash($en)]
                : ['title' => '', 'body' => '', 'location' => '', 'unlock' => '', 'stale' => false, 'missing' => true];
        }
    }
    admin_view('entry', $id ? 'Eintrag bearbeiten' : ($sug ? 'Vorschlag freischalten' : 'Neuer Eintrag'),
        ['en' => $en, 'map' => true, 'sug' => $sug, 'errors' => $errors, 'tr' => $tr]);
}

function admin_sources(bool $post): void
{
    if ($post) {
        $id = (int) post('id');
        if (post('do') === 'toggle') {
            q('UPDATE sources SET enabled = 1 - enabled WHERE id = ?', [$id]);
        } elseif (post('do') === 'delete') {
            q('DELETE FROM sources WHERE id = ?', [$id]);
            flash('Quelle gelöscht.');
        } elseif (post('name') !== '' && http_url(post('url'))) {
            $n = q('INSERT OR IGNORE INTO sources (name, url) VALUES (?, ?)', [post('name'), post('url')])->rowCount();
            flash($n ? 'Quelle hinzugefügt.' : 'Diese Quelle gibt es schon.');
        } else {
            flash('Nicht gespeichert: Name und eine Feed-Adresse mit https:// werden gebraucht.');
        }
        redirect('/admin/sources');
    }
    admin_view('sources', 'Quellen', ['rows' => q('SELECT * FROM sources ORDER BY id')->fetchAll()]);
}
