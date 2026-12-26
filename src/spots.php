<?php
declare(strict_types=1);

// Arten von Orten auf der Karte: die Kategorien mit Fundort und drei, die es nur hier gibt.
const KINDS = ['easter-eggs', 'geheimnisse', 'waffen-und-autos', 'tresor-codes', 'sammelobjekte', 'geld', 'stunts', 'orte'];
const SPOTS_PER_DAY = 20;

function kind_name(string $k, ?string $lang = null): string
{
    return in_array($k, CATEGORIES, true) ? cat($k, $lang)['name'] : strings($lang ?? lang())['kinds'][$k];
}

function map_url(?string $lang = null): string
{
    return url('/' . t('map_slug', [], $lang), $lang);
}

/** Position aus einer Eingabe oder null, wenn sie fehlt oder außerhalb der Karte liegt. */
function map_point(mixed $x, mixed $y): ?array
{
    if (!is_numeric($x) || !is_numeric($y)) {
        return null;
    }
    [$x, $y] = [round((float) $x, 3), round((float) $y, 3)];
    return $x >= 0 && $x <= 9 && $y >= 0 && $y <= 13 ? [$x, $y] : null;
}

/** Nächster benannter Ort, zum Beschreiben einer Position. */
function near_place(float $x, float $y): string
{
    static $places = null;
    $places ??= array_filter(require ROOT . '/seed/places.php', fn($p) => !in_array($p[3], ['county', 'sea'], true));
    $best = ['', INF];
    foreach ($places as [$name, $px, $py]) {
        $d = hypot($px - $x, $py - $y);
        if ($d < $best[1]) {
            $best = [$name, $d];
        }
    }
    return $best[0];
}

/** Prüft die Eingaben eines Ortes. Gibt [Werte, Fehlerschlüssel] zurück. */
function check_spot(array $in): array
{
    $s = fn($k) => is_string($in[$k] ?? null) && mb_check_encoding($in[$k], 'UTF-8') ? trim(str_replace("\r\n", "\n", $in[$k])) : '';
    $v = ['kind' => $s('kind'), 'title' => (string) preg_replace('/\s+/u', ' ', $s('title')), 'body' => $s('body')];
    $p = map_point($in['x'] ?? null, $in['y'] ?? null);
    $bad = match (true) {
        !in_array($v['kind'], KINDS, true) => 'spot_bad_kind',
        mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 80 => 'spot_bad_title',
        mb_strlen($v['body']) < 10 || mb_strlen($v['body']) > 600 => 'spot_bad_body',
        $p === null => 'spot_bad_pos',
        default => '',
    };
    return [$v + ['x' => $p[0] ?? 0, 'y' => $p[1] ?? 0], $bad];
}

/** Alles, was auf der Karte steht: Einträge mit Position, freigeschaltete Orte und die eigenen des Nutzers. */
function map_spots(?array $user): array
{
    $out = [];
    foreach (entries('e.x IS NOT NULL', [], 'e.id') as $en) {
        if (in_array($en['category'], KINDS, true)) {
            $out[] = ['id' => 'e' . $en['id'], 'entry' => (int) $en['id'], 'kind' => $en['category'], 'title' => $en['title'],
                'body' => mb_strimwidth(str_replace("\n", ' ', $en['body']), 0, 220, '…'), 'loc' => $en['location'],
                'x' => (float) $en['x'], 'y' => (float) $en['y'], 'url' => entry_url($en)];
        }
    }
    foreach (q("SELECT * FROM spots WHERE status = 'online' OR user_id = ? ORDER BY id", [$user['id'] ?? 0]) as $s) {
        $out[] = ['id' => 's' . $s['id'], 'kind' => $s['kind'], 'title' => $s['title'], 'body' => $s['body'], 'loc' => near_place((float) $s['x'], (float) $s['y']),
            'x' => (float) $s['x'], 'y' => (float) $s['y'], 'lang' => $s['lang'], 'status' => $s['status'],
            'mine' => $user && (int) $s['user_id'] === (int) $user['id']];
    }
    return $out;
}

function page_map(): void
{
    $user = current_user();
    $spots = map_spots($user);
    render('map', [
        'title' => t('map_title'), 'desc' => t('map_desc'), 'spots' => $spots, 'map' => true,
        'alts' => alternates(fn($l) => map_url($l)),
        'jsonld' => [breadcrumb([[t('home'), url('/')], [t('map_nav'), map_url()]])],
    ]);
}

/** Orte eintragen und eigene löschen. Eingetragenes ist erst nach Freischaltung für alle sichtbar. */
function api_spots(string $method): void
{
    header('Content-Type: application/json');
    $fail = function (int $code, string $key): void {
        http_response_code($code);
        echo json_encode(['error' => t($key, ['n' => SPOTS_PER_DAY])], JSON_UNESCAPED_UNICODE);
    };
    if ($method !== 'POST') {
        http_response_code(405);
        return;
    }
    $in = json_decode((string) file_get_contents('php://input', length: 20_000), true);
    $in = is_array($in) ? $in : [];
    if (in_array($in['lang'] ?? '', languages(), true)) {
        lang($in['lang']);
    }
    $user = current_user();
    if (!$user) {
        $fail(401, 'spot_login');
        return;
    }
    if (isset($in['delete'])) {
        q('DELETE FROM spots WHERE id = ? AND user_id = ?', [(int) $in['delete'], $user['id']]);
        echo '{"ok":true}';
        return;
    }
    [$v, $bad] = check_spot($in);
    if ($bad !== '') {
        $fail(422, $bad);
        return;
    }
    if (!$user['admin'] && q('SELECT COUNT(*) FROM spots WHERE user_id = ? AND created_at > ?',
            [$user['id'], gmdate('Y-m-d\TH:i:s\Z', time() - 86400)])->fetchColumn() >= SPOTS_PER_DAY) {
        $fail(429, 'spot_limit');
        return;
    }
    if (q('SELECT 1 FROM spots WHERE user_id = ? AND title = ? AND x = ? AND y = ?', [$user['id'], $v['title'], $v['x'], $v['y']])->fetchColumn()) {
        $fail(409, 'spot_twice');
        return;
    }
    $first = !q("SELECT 1 FROM spots WHERE status = 'offen'")->fetchColumn();
    $status = $user['admin'] ? 'online' : 'offen';
    q('INSERT INTO spots (user_id, kind, title, body, x, y, lang, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$user['id'], $v['kind'], $v['title'], $v['body'], $v['x'], $v['y'], lang(), $status, now()]);
    $id = (int) db()->lastInsertId();
    echo json_encode(['spot' => $v + ['id' => "s$id", 'lang' => lang(), 'status' => $status, 'mine' => true, 'loc' => near_place($v['x'], $v['y'])],
        'message' => t($status === 'online' ? 'spot_live' : 'spot_sent')], JSON_UNESCAPED_UNICODE);
    // Nur beim ersten offenen Ort eine Mail, sonst füllt eine fleißige Community das Postfach.
    foreach ($first && $status === 'offen' ? admin_emails() : [] as $to) {
        try {
            send_mail($to, 'Neuer Ort auf der Karte zum Freischalten', 'Zum Prüfen: ' . base_url() . "/admin/spots\n");
        } catch (Throwable $e) {
            error_log('Admin-Mail: ' . $e->getMessage());
        }
    }
}

function admin_spots(): void
{
    $status = in_array($_GET['status'] ?? '', ['online', 'abgelehnt'], true) ? $_GET['status'] : 'offen';
    admin_view('spots', 'Orte auf der Karte', ['status' => $status,
        'rows' => q('SELECT s.*, u.email FROM spots s LEFT JOIN users u ON u.id = s.user_id WHERE s.status = ? ORDER BY s.id DESC LIMIT 200', [$status])->fetchAll()]);
}

function admin_spot(bool $post, int $id): void
{
    $s = q('SELECT s.*, u.email FROM spots s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$id])->fetch() ?: not_found();
    $error = '';
    if ($post && post('do') === 'delete') {
        q('DELETE FROM spots WHERE id = ?', [$id]);
        flash('Ort gelöscht.');
        redirect('/admin/spots');
    }
    if ($post && post('do') === 'reject') {
        q("UPDATE spots SET status = 'abgelehnt' WHERE id = ?", [$id]);
        flash('Ort abgelehnt.');
        redirect('/admin/spots');
    }
    if ($post) {
        [$v, $bad] = check_spot($_POST);
        if ($bad === '') {
            q("UPDATE spots SET kind = ?, title = ?, body = ?, x = ?, y = ?, status = 'online' WHERE id = ?",
                [$v['kind'], $v['title'], $v['body'], $v['x'], $v['y'], $id]);
            flash('Gespeichert und auf der Karte sichtbar.');
            redirect('/admin/spots');
        }
        $error = t($bad);
        $s = $v + $s;
    }
    admin_view('spot', $s['status'] === 'online' ? 'Ort bearbeiten' : 'Ort prüfen', ['s' => $s, 'error' => $error, 'map' => true]);
}
