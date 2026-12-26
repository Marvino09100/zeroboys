<?php
declare(strict_types=1);

const DB_VERSION = 2;

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $pdo = new PDO('sqlite:' . config('db_path'), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < DB_VERSION) {
        migrate($pdo);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Ein paralleler Erstaufruf kann schneller gewesen sein.
        $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        if ($version < 1) {
            create_tables($pdo);
        }
        if ($version < 2) {
            add_map($pdo);
        }
        $pdo->exec('PRAGMA user_version = ' . DB_VERSION);
        $pdo->exec('COMMIT');
    } catch (Throwable $t) {
        $pdo->exec('ROLLBACK');
        throw $t;
    }
}

function create_tables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE entries (
            id INTEGER PRIMARY KEY, category TEXT NOT NULL, slug TEXT NOT NULL, title TEXT NOT NULL,
            body TEXT NOT NULL, location TEXT NOT NULL DEFAULT '', code TEXT NOT NULL DEFAULT '',
            unlock TEXT NOT NULL DEFAULT '', trust TEXT NOT NULL DEFAULT 'einzeln',
            missable INTEGER NOT NULL DEFAULT 0, sources TEXT NOT NULL DEFAULT '',
            published INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL, updated_at TEXT NOT NULL,
            UNIQUE (category, slug));
        CREATE TABLE sources (
            id INTEGER PRIMARY KEY, name TEXT NOT NULL, url TEXT NOT NULL UNIQUE,
            enabled INTEGER NOT NULL DEFAULT 1, last_run TEXT, last_result TEXT NOT NULL DEFAULT '');
        CREATE TABLE suggestions (
            id INTEGER PRIMARY KEY, title TEXT NOT NULL, excerpt TEXT NOT NULL, url TEXT NOT NULL,
            url_hash TEXT NOT NULL UNIQUE, category TEXT NOT NULL, score INTEGER NOT NULL,
            source TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'offen',
            published_at TEXT, found_at TEXT NOT NULL,
            entry_id INTEGER REFERENCES entries(id) ON DELETE SET NULL);
        CREATE INDEX suggestions_status ON suggestions(status, score);
        CREATE TABLE translations (
            entry_id INTEGER NOT NULL REFERENCES entries(id) ON DELETE CASCADE, lang TEXT NOT NULL,
            slug TEXT NOT NULL, title TEXT NOT NULL, body TEXT NOT NULL, location TEXT NOT NULL DEFAULT '',
            unlock TEXT NOT NULL DEFAULT '', source_hash TEXT NOT NULL,
            PRIMARY KEY (entry_id, lang));
        CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE, created_at TEXT NOT NULL);
        CREATE TABLE login_tokens (hash TEXT PRIMARY KEY, email TEXT NOT NULL, lang TEXT NOT NULL, expires INTEGER NOT NULL);
        CREATE TABLE login_requests (key TEXT NOT NULL, at INTEGER NOT NULL);
        CREATE TABLE sessions (
            hash TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
        CREATE TABLE progress (
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            entry_id INTEGER NOT NULL REFERENCES entries(id) ON DELETE CASCADE, PRIMARY KEY (user_id, entry_id));
        CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
    ");
    foreach (require ROOT . '/seed/entries.php' as $row) {
        $id = save_entry($row, null, $pdo);
        foreach ($row['i18n'] ?? [] as $lang => $tr) {
            save_translation($id, $lang, $tr, $pdo);
        }
    }
    $st = $pdo->prepare('INSERT INTO sources (name, url) VALUES (?, ?)');
    foreach (require ROOT . '/seed/sources.php' as $s) {
        $st->execute($s);
    }
}

/** Version 2: Position der Einträge auf der Karte und Orte von Nutzern. */
function add_map(PDO $pdo): void
{
    $pdo->exec("
        ALTER TABLE entries ADD COLUMN x REAL;
        ALTER TABLE entries ADD COLUMN y REAL;
        CREATE TABLE spots (
            id INTEGER PRIMARY KEY, user_id INTEGER REFERENCES users(id) ON DELETE SET NULL, kind TEXT NOT NULL,
            title TEXT NOT NULL, body TEXT NOT NULL, x REAL NOT NULL, y REAL NOT NULL, lang TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'offen', created_at TEXT NOT NULL);
        CREATE INDEX spots_status ON spots(status);
    ");
    $st = $pdo->prepare('UPDATE entries SET x = ?, y = ? WHERE title = ?');
    foreach (require ROOT . '/seed/positions.php' as $title => [$x, $y]) {
        $st->execute([$x, $y, $title]);
    }
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function setting(string $key, string $default = ''): string
{
    $v = q('SELECT value FROM settings WHERE key = ?', [$key])->fetchColumn();
    return $v === false ? $default : (string) $v;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}
