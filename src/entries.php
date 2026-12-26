<?php
declare(strict_types=1);

/** Legt einen Eintrag an oder ändert ihn. Der Slug bleibt beim Ändern gleich, damit Links gültig bleiben. */
function save_entry(array $in, ?int $id = null, ?PDO $pdo = null): int
{
    $pdo ??= db();
    $v = [
        'category' => $in['category'], 'title' => $in['title'], 'body' => $in['body'],
        'location' => $in['location'] ?? '', 'code' => $in['code'] ?? '', 'unlock' => $in['unlock'] ?? '',
        'trust' => $in['trust'] ?? 'einzeln', 'missable' => (int) ($in['missable'] ?? 0),
        'sources' => $in['sources'] ?? '', 'published' => (int) ($in['published'] ?? 1), 'updated_at' => now(),
    ];
    if (array_key_exists('x', $in)) {
        $v += ['x' => $in['x'], 'y' => $in['y']];
    }
    $base = $slug = slugify($in['title']);
    if ($id !== null) {
        $st = $pdo->prepare('SELECT slug FROM entries WHERE id = ?');
        $st->execute([$id]);
        $base = $slug = (string) $st->fetchColumn();
    }
    $taken = $pdo->prepare('SELECT 1 FROM entries WHERE category = ? AND slug = ? AND id <> ?');
    for ($n = 2; ; $n++) {
        $taken->execute([$v['category'], $slug, $id ?? 0]);
        if (!$taken->fetchColumn()) {
            break;
        }
        $slug = "$base-$n";
    }
    $v['slug'] = $slug;
    if ($id === null) {
        $v['created_at'] = $v['updated_at'];
        $cols = array_keys($v);
        $pdo->prepare('INSERT INTO entries (' . implode(',', $cols) . ') VALUES (:' . implode(',:', $cols) . ')')->execute($v);
        return (int) $pdo->lastInsertId();
    }
    $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($v)));
    $pdo->prepare("UPDATE entries SET $set WHERE id = :id")->execute($v + ['id' => $id]);
    return $id;
}

/** Kennung des deutschen Textes. Weicht sie ab, ist die Übersetzung veraltet. */
function source_hash(array $en): string
{
    return sha1(implode("\0", [$en['title'], $en['body'], $en['location'], $en['unlock']]));
}

function save_translation(int $id, string $lang, array $tr, ?PDO $pdo = null): void
{
    $pdo ??= db();
    $st = $pdo->prepare('SELECT * FROM entries WHERE id = ?');
    $st->execute([$id]);
    $en = $st->fetch();
    $st = $pdo->prepare('SELECT slug FROM translations WHERE entry_id = ? AND lang = ?');
    $st->execute([$id, $lang]);
    $slug = $st->fetchColumn();
    if ($slug === false) {
        $base = $slug = slugify($tr['title']);
        $taken = $pdo->prepare('SELECT 1 FROM translations t JOIN entries e ON e.id = t.entry_id
            WHERE t.lang = ? AND e.category = ? AND t.slug = ?');
        for ($n = 2; ; $n++) {
            $taken->execute([$lang, $en['category'], $slug]);
            if (!$taken->fetchColumn()) {
                break;
            }
            $slug = "$base-$n";
        }
    }
    $pdo->prepare('INSERT OR REPLACE INTO translations (entry_id, lang, slug, title, body, location, unlock, source_hash)
        VALUES (?,?,?,?,?,?,?,?)')->execute([$id, $lang, $slug, $tr['title'], $tr['body'],
        $tr['location'] ?? '', $tr['unlock'] ?? '', source_hash($en)]);
}

/** Einträge in der aktuellen Sprache. Ohne Übersetzung erscheint ein Eintrag in anderen Sprachen nicht. */
function entries(string $where = '1', array $args = [], string $order = 'e.id', ?string $lang = null): array
{
    $lang ??= lang();
    if ($lang === 'de') {
        return q("SELECT e.* FROM entries e WHERE e.published = 1 AND ($where) ORDER BY $order", $args)->fetchAll();
    }
    return q("SELECT * FROM (SELECT e.id, e.category, t.slug, t.title, t.body, t.location, e.code, t.unlock, e.trust,
            e.missable, e.sources, e.published, e.created_at, e.updated_at, e.x, e.y
        FROM entries e JOIN translations t ON t.entry_id = e.id AND t.lang = '$lang' WHERE e.published = 1) e
        WHERE ($where) ORDER BY $order", $args)->fetchAll();
}

/**
 * Zu wenig Inhalt für eine eigene Seite bei Google (z. B. Cheat ohne bekannten Code).
 * Solche Seiten bleiben erreichbar, bekommen aber noindex; in der Kategorieliste zählen sie mit.
 */
function is_thin(array $en): bool
{
    return $en['category'] === 'cheats' ? $en['code'] === '' : mb_strlen($en['body'] . $en['location'] . $en['unlock']) < 60;
}

/** Adressen desselben Eintrags in allen aktiven Sprachen. */
function entry_alternates(int $id): array
{
    $out = [];
    foreach (languages() as $l) {
        if ($rows = entries('e.id = ?', [$id], 'e.id', $l)) {
            $out[$l] = entry_url($rows[0], $l);
        }
    }
    return $out;
}

/** Adressen, die sich nach Umbenennung nicht ändern, aber nach Kategoriewechsel: über den Slug finden. */
function entry_by_slug_anywhere(string $slug): ?array
{
    return entries('e.slug = ?', [$slug])[0] ?? null;
}
