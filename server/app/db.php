<?php
declare(strict_types=1);

require_once __DIR__ . '/cars.php';

/** Verzeichnis mit Datenbank, Sitzungen und Backups. Liegt nie im Web-Verzeichnis. */
function data_dir(): string
{
    static $dir = null;
    if ($dir === null) {
        $dir = getenv('WIS_DATA_DIR') ?: dirname(__DIR__) . '/data';
        foreach (['', '/sessions', '/backups'] as $sub) {
            if (!is_dir($dir . $sub) && !@mkdir($dir . $sub, 0700, true) && !is_dir($dir . $sub)) {
                throw new RuntimeException("Datenverzeichnis kann nicht angelegt werden: $dir$sub");
            }
        }
        $dir = realpath($dir);
    }
    return $dir;
}

/** Vereinheitlicht Text für die Suche: klein geschrieben, ü = ue, ß = ss. */
function fold(?string $s): string
{
    return strtr(mb_strtolower((string) $s, 'UTF-8'), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ï' => 'i', 'ó' => 'o', 'ô' => 'o', 'ò' => 'o', 'ú' => 'u', 'ç' => 'c', 'š' => 's']);
}

/** Nur Buchstaben und Ziffern: "B-AB 123" und "bab123" sind damit gleich. */
function compact_text(?string $s): string
{
    return preg_replace('/[^a-z0-9]/', '', fold($s)) ?? '';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = 'sqlite:' . data_dir() . '/werkstatt.sqlite';
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ];
    // Ab PHP 8.4 gibt es eine eigene SQLite-Klasse, die alte Methode ist ab 8.5 veraltet.
    if (method_exists(PDO::class, 'connect')) {
        $p = PDO::connect($dsn, null, null, $opt);
        $p->createFunction('fold', 'fold', 1);
        $p->createFunction('compact', 'compact_text', 1);
        $p->createFunction('plate_format', 'plate_format', 1);
        $p->createFunction('car_make', 'car_make', 1);
        $p->createFunction('car_model', 'car_model', 2);
    } else {
        $p = new PDO($dsn, null, null, $opt);
        $p->sqliteCreateFunction('fold', 'fold', 1);
        $p->sqliteCreateFunction('compact', 'compact_text', 1);
        $p->sqliteCreateFunction('plate_format', 'plate_format', 1);
        $p->sqliteCreateFunction('car_make', 'car_make', 1);
        $p->sqliteCreateFunction('car_model', 'car_model', 2);
    }
    $p->exec('PRAGMA journal_mode = WAL');
    $p->exec('PRAGMA foreign_keys = ON');
    $p->exec('PRAGMA secure_delete = ON'); // Gelöschte Kundendaten werden überschrieben
    migrate($p);
    return $pdo = $p;
}

/**
 * Einheitliche Schreibweise für Kennzeichen: „hgw-m201“ wird zu „HGW M 201“.
 * Ausländische und besondere Kennzeichen bleiben bis auf Großschreibung und Leerzeichen, wie sie sind.
 */
function plate_format(string $s): string
{
    $s = trim(preg_replace('/\s+/u', ' ', mb_strtoupper($s, 'UTF-8')));
    $sep = '[ .:·–-]';
    // Ort und Buchstaben getrennt, oder zusammen in der einzig möglichen Aufteilung 3 + 2
    if (preg_match("/^([A-ZÄÖÜ]{1,3})$sep+([A-Z]{1,2})$sep*([1-9]\\d{0,3})$sep*([EH]?)$/u", $s, $m)
        || preg_match("/^([A-ZÄÖÜ]{3})([A-Z]{2})$sep*([1-9]\\d{0,3})$sep*([EH]?)$/u", $s, $m)) {
        return "$m[1] $m[2] $m[3]$m[4]";
    }
    return $s;
}

/** Bei „HGWM201“ ist offen, ob HGW M 201 oder HG WM 201 gemeint ist. */
function plate_unclear(string $s): bool
{
    return (bool) preg_match('/^([A-ZÄÖÜ]{2,3}[1-9]\d{0,3}|[A-ZÄÖÜ]{4}[ -]?[1-9]\d{0,3})[EH]?$/u', $s);
}

/** Bringt die Datenbank auf den aktuellen Stand. Neue Schritte nur hinten anfügen. */
function migrate(PDO $p): void
{
    $meta = "version INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL, created_by INTEGER REFERENCES users(id),
        updated_at TEXT NOT NULL, updated_by INTEGER REFERENCES users(id)";
    $steps = [
        1 => "
        CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            name TEXT NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK (role IN ('admin','mitarbeiter')),
            active INTEGER NOT NULL DEFAULT 1, must_change INTEGER NOT NULL DEFAULT 0,
            epoch INTEGER NOT NULL DEFAULT 1, last_login TEXT, created_at TEXT NOT NULL);
        CREATE TABLE login_attempts (id INTEGER PRIMARY KEY, username TEXT NOT NULL, ip TEXT NOT NULL, at INTEGER NOT NULL);
        CREATE INDEX login_attempts_at ON login_attempts(at);
        CREATE TABLE audit (id INTEGER PRIMARY KEY AUTOINCREMENT, at TEXT NOT NULL, user_id INTEGER REFERENCES users(id),
            action TEXT NOT NULL, entity TEXT NOT NULL DEFAULT '', entity_id INTEGER);
        CREATE TABLE customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT, salutation TEXT NOT NULL DEFAULT '',
            first_name TEXT NOT NULL DEFAULT '', last_name TEXT NOT NULL DEFAULT '', company TEXT NOT NULL DEFAULT '',
            street TEXT NOT NULL DEFAULT '', zip TEXT NOT NULL DEFAULT '', city TEXT NOT NULL DEFAULT '',
            phone TEXT NOT NULL DEFAULT '', mobile TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '', $meta);
        CREATE TABLE vehicles (
            id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
            make TEXT NOT NULL, model TEXT NOT NULL DEFAULT '', plate TEXT NOT NULL DEFAULT '', vin TEXT NOT NULL DEFAULT '',
            hsn TEXT NOT NULL DEFAULT '', tsn TEXT NOT NULL DEFAULT '', first_reg TEXT NOT NULL DEFAULT '',
            engine TEXT NOT NULL DEFAULT '', fuel TEXT NOT NULL DEFAULT '', km INTEGER, hu TEXT NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '', $meta);
        CREATE INDEX vehicles_customer ON vehicles(customer_id);
        CREATE TABLE history (
            id INTEGER PRIMARY KEY AUTOINCREMENT, vehicle_id INTEGER NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
            date TEXT NOT NULL, kind TEXT NOT NULL, km INTEGER, title TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '', parts TEXT NOT NULL DEFAULT '',
            next_date TEXT NOT NULL DEFAULT '', next_km INTEGER, $meta);
        CREATE INDEX history_vehicle ON history(vehicle_id, date);
        CREATE TABLE tips (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, category TEXT NOT NULL,
            make TEXT NOT NULL DEFAULT '', model TEXT NOT NULL DEFAULT '', body TEXT NOT NULL, $meta);
        CREATE TABLE resets (
            id INTEGER PRIMARY KEY AUTOINCREMENT, make TEXT NOT NULL, model TEXT NOT NULL,
            year_from INTEGER, year_to INTEGER, kind TEXT NOT NULL, tools TEXT NOT NULL DEFAULT '',
            steps TEXT NOT NULL, notes TEXT NOT NULL DEFAULT '', $meta);
        ",
        2 => "
        ALTER TABLE customers ADD COLUMN privacy_date TEXT NOT NULL DEFAULT '';
        ALTER TABLE customers ADD COLUMN consent_date TEXT NOT NULL DEFAULT '';
        ALTER TABLE customers ADD COLUMN consent_ways TEXT NOT NULL DEFAULT '';
        ",
        3 => "
        ALTER TABLE users ADD COLUMN totp_secret TEXT NOT NULL DEFAULT '';
        ALTER TABLE users ADD COLUMN totp_last INTEGER NOT NULL DEFAULT 0;
        CREATE TABLE passkeys (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            cred_id TEXT NOT NULL UNIQUE, public_key TEXT NOT NULL, sign_count INTEGER NOT NULL DEFAULT 0, rp_id TEXT NOT NULL,
            name TEXT NOT NULL, created_at TEXT NOT NULL, last_used TEXT);
        CREATE INDEX passkeys_user ON passkeys(user_id);
        CREATE TABLE recovery_codes (id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, hash TEXT NOT NULL);
        CREATE INDEX recovery_user ON recovery_codes(user_id);
        ",
        4 => "
        CREATE TABLE appointments (
            id INTEGER PRIMARY KEY AUTOINCREMENT, date TEXT NOT NULL, start TEXT NOT NULL, until TEXT NOT NULL,
            title TEXT NOT NULL, kind TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Geplant',
            customer_id INTEGER REFERENCES customers(id) ON DELETE CASCADE, vehicle_id INTEGER REFERENCES vehicles(id) ON DELETE SET NULL,
            guest TEXT NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '', $meta);
        CREATE INDEX appointments_date ON appointments(date, start);
        CREATE INDEX appointments_customer ON appointments(customer_id);
        CREATE INDEX appointments_vehicle ON appointments(vehicle_id);
        CREATE TABLE reminders (
            id INTEGER PRIMARY KEY AUTOINCREMENT, vehicle_id INTEGER NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
            due TEXT NOT NULL, way TEXT NOT NULL, at TEXT NOT NULL, user_id INTEGER REFERENCES users(id));
        CREATE INDEX reminders_vehicle ON reminders(vehicle_id);
        ",
        // Rolle Manager: SQLite kann eine Prüfregel nur durch Neuaufbau der Tabelle ändern
        5 => "
        CREATE TABLE users_neu (
            id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            name TEXT NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK (role IN ('admin','manager','mitarbeiter')),
            active INTEGER NOT NULL DEFAULT 1, must_change INTEGER NOT NULL DEFAULT 0,
            epoch INTEGER NOT NULL DEFAULT 1, last_login TEXT, created_at TEXT NOT NULL,
            totp_secret TEXT NOT NULL DEFAULT '', totp_last INTEGER NOT NULL DEFAULT 0);
        INSERT INTO users_neu (id, username, name, password_hash, role, active, must_change, epoch, last_login, created_at, totp_secret, totp_last)
            SELECT id, username, name, password_hash, role, active, must_change, epoch, last_login, created_at, totp_secret, totp_last FROM users;
        DROP TABLE users;
        ALTER TABLE users_neu RENAME TO users;
        ",
        6 => "UPDATE vehicles SET plate = plate_format(plate), version = version + 1 WHERE plate <> plate_format(plate);",
        7 => "
        CREATE TABLE screens (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, token_hash TEXT NOT NULL UNIQUE,
            idle_min INTEGER NOT NULL DEFAULT 60, plan INTEGER NOT NULL DEFAULT 1, last_seen INTEGER NOT NULL DEFAULT 0,
            show_kind TEXT NOT NULL DEFAULT '', show_id INTEGER, photo TEXT NOT NULL DEFAULT '',
            pos INTEGER NOT NULL DEFAULT 0, zoom INTEGER NOT NULL DEFAULT 0, pages INTEGER NOT NULL DEFAULT -1, changed_at INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL, created_by INTEGER REFERENCES users(id));
        CREATE TABLE pairings (id INTEGER PRIMARY KEY, token_hash TEXT NOT NULL UNIQUE, code TEXT NOT NULL UNIQUE, ip TEXT NOT NULL, at INTEGER NOT NULL);
        CREATE TABLE checklist (
            id INTEGER PRIMARY KEY AUTOINCREMENT, appointment_id INTEGER NOT NULL REFERENCES appointments(id) ON DELETE CASCADE,
            text TEXT NOT NULL, done_at TEXT, done_by INTEGER REFERENCES users(id));
        CREATE INDEX checklist_appointment ON checklist(appointment_id);
        ",
        8 => "
        ALTER TABLE screens ADD COLUMN design TEXT NOT NULL DEFAULT '';
        CREATE TABLE screen_images (screen_id INTEGER PRIMARY KEY REFERENCES screens(id) ON DELETE CASCADE, name TEXT NOT NULL, data BLOB NOT NULL);
        ",
        9 => "
        ALTER TABLE screens ADD COLUMN device_hash TEXT NOT NULL DEFAULT '';
        ALTER TABLE screens ADD COLUMN device_seen INTEGER NOT NULL DEFAULT 0;
        ALTER TABLE screens ADD COLUMN command TEXT NOT NULL DEFAULT '';
        ALTER TABLE screens ADD COLUMN command_at INTEGER NOT NULL DEFAULT 0;
        ALTER TABLE screens ADD COLUMN command_sent INTEGER NOT NULL DEFAULT 0;
        ",
        // slot: Tag und Uhrzeit, für die zugesagt wurde. Wird der Termin verschoben, gilt die Antwort nicht mehr.
        10 => "
        CREATE TABLE attendance (
            appointment_id INTEGER NOT NULL REFERENCES appointments(id) ON DELETE CASCADE, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            answer INTEGER NOT NULL, slot TEXT NOT NULL, at TEXT NOT NULL, PRIMARY KEY (appointment_id, user_id)) WITHOUT ROWID;
        ",
        // Ältere Termine konnten nicht beantwortet werden und zählen in der Statistik nicht als unbeantwortet
        11 => "
        ALTER TABLE users ADD COLUMN attends INTEGER NOT NULL DEFAULT 1;
        INSERT OR IGNORE INTO settings (key, value) VALUES ('attendance_since', date('now', 'localtime'));
        ",
        // Hersteller und Modelle wie in der Liste schreiben
        12 => implode('', array_map(fn ($t) => "UPDATE $t SET make = car_make(make), model = car_model(make, model), version = version + 1
            WHERE make <> car_make(make) OR model <> car_model(make, model);", ['vehicles', 'tips', 'resets'])),
        // Eigene Zahlen für die Statistik, ohne Namen und Kennzeichen. Auslöser halten sie aktuell, Löschen von Kunden,
        // Fahrzeugen und alten Terminen ändert sie nicht. Als Korrektur zählt: eine Arbeit einzeln löschen, Kunden oder
        // Termine am Tag der Anlage löschen, geplante Termine vor ihrem Tag löschen.
        13 => "
        CREATE TABLE stat_work (id INTEGER PRIMARY KEY, date TEXT NOT NULL, kind TEXT NOT NULL, car INTEGER NOT NULL, make TEXT NOT NULL);
        CREATE INDEX stat_work_date ON stat_work(date);
        CREATE INDEX stat_work_car ON stat_work(car);
        CREATE TABLE stat_dates (id INTEGER PRIMARY KEY, date TEXT NOT NULL, status TEXT NOT NULL, slot TEXT NOT NULL, creator INTEGER);
        CREATE INDEX stat_dates_date ON stat_dates(date);
        CREATE TABLE stat_customers (id INTEGER PRIMARY KEY, date TEXT NOT NULL);
        CREATE TABLE stat_answers (appointment_id INTEGER NOT NULL, user_id INTEGER NOT NULL, answer INTEGER NOT NULL, slot TEXT NOT NULL,
            PRIMARY KEY (appointment_id, user_id)) WITHOUT ROWID;
        INSERT INTO stat_work SELECT h.id, h.date, h.kind, v.id, v.make FROM history h JOIN vehicles v ON v.id = h.vehicle_id;
        INSERT INTO stat_dates SELECT id, date, status, date || ' ' || start || ' ' || until, created_by FROM appointments;
        INSERT INTO stat_customers SELECT id, substr(created_at, 1, 10) FROM customers;
        INSERT INTO stat_answers SELECT appointment_id, user_id, answer, slot FROM attendance;
        CREATE TRIGGER stat_work_new AFTER INSERT ON history BEGIN
            DELETE FROM stat_work WHERE id = NEW.id;
            INSERT INTO stat_work SELECT NEW.id, NEW.date, NEW.kind, v.id, v.make FROM vehicles v WHERE v.id = NEW.vehicle_id; END;
        CREATE TRIGGER stat_work_edit AFTER UPDATE ON history BEGIN
            DELETE FROM stat_work WHERE id = NEW.id;
            INSERT INTO stat_work SELECT NEW.id, NEW.date, NEW.kind, v.id, v.make FROM vehicles v WHERE v.id = NEW.vehicle_id; END;
        CREATE TRIGGER stat_work_make AFTER UPDATE OF make ON vehicles BEGIN UPDATE stat_work SET make = NEW.make WHERE car = NEW.id; END;
        CREATE TRIGGER stat_work_del AFTER DELETE ON history WHEN EXISTS (SELECT 1 FROM vehicles WHERE id = OLD.vehicle_id) BEGIN
            DELETE FROM stat_work WHERE id = OLD.id; END;
        CREATE TRIGGER stat_dates_new AFTER INSERT ON appointments BEGIN
            DELETE FROM stat_dates WHERE id = NEW.id;
            INSERT INTO stat_dates VALUES (NEW.id, NEW.date, NEW.status, NEW.date || ' ' || NEW.start || ' ' || NEW.until, NEW.created_by); END;
        CREATE TRIGGER stat_dates_edit AFTER UPDATE ON appointments BEGIN
            DELETE FROM stat_dates WHERE id = NEW.id;
            INSERT INTO stat_dates VALUES (NEW.id, NEW.date, NEW.status, NEW.date || ' ' || NEW.start || ' ' || NEW.until, NEW.created_by); END;
        CREATE TRIGGER stat_dates_del AFTER DELETE ON appointments
            WHEN substr(OLD.created_at, 1, 10) = date('now', 'localtime') OR (OLD.date > date('now', 'localtime') AND OLD.status = 'Geplant') BEGIN
            DELETE FROM stat_dates WHERE id = OLD.id; DELETE FROM stat_answers WHERE appointment_id = OLD.id; END;
        CREATE TRIGGER stat_customers_new AFTER INSERT ON customers BEGIN
            DELETE FROM stat_customers WHERE id = NEW.id;
            INSERT INTO stat_customers VALUES (NEW.id, substr(NEW.created_at, 1, 10)); END;
        CREATE TRIGGER stat_customers_del AFTER DELETE ON customers WHEN substr(OLD.created_at, 1, 10) = date('now', 'localtime') BEGIN
            DELETE FROM stat_customers WHERE id = OLD.id; END;
        CREATE TRIGGER stat_answers_new AFTER INSERT ON attendance BEGIN
            DELETE FROM stat_answers WHERE appointment_id = NEW.appointment_id AND user_id = NEW.user_id;
            INSERT INTO stat_answers VALUES (NEW.appointment_id, NEW.user_id, NEW.answer, NEW.slot); END;
        CREATE TRIGGER stat_answers_edit AFTER UPDATE ON attendance BEGIN
            DELETE FROM stat_answers WHERE appointment_id = NEW.appointment_id AND user_id = NEW.user_id;
            INSERT INTO stat_answers VALUES (NEW.appointment_id, NEW.user_id, NEW.answer, NEW.slot); END;
        CREATE TRIGGER stat_answers_del AFTER DELETE ON attendance WHEN EXISTS (SELECT 1 FROM appointments WHERE id = OLD.appointment_id) BEGIN
            DELETE FROM stat_answers WHERE appointment_id = OLD.appointment_id AND user_id = OLD.user_id; END;
        ",
        // Vormerkungen ohne festen Termin. Wird der daraus entstandene Termin abgesagt oder vorher gelöscht, ist die Arbeit wieder offen.
        14 => "
        CREATE TABLE todos (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, due TEXT NOT NULL DEFAULT '',
            customer_id INTEGER REFERENCES customers(id) ON DELETE CASCADE, vehicle_id INTEGER REFERENCES vehicles(id) ON DELETE SET NULL,
            guest TEXT NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '', done_at TEXT,
            appointment_id INTEGER REFERENCES appointments(id) ON DELETE SET NULL, $meta);
        CREATE INDEX todos_open ON todos(done_at, due);
        CREATE INDEX todos_customer ON todos(customer_id);
        CREATE INDEX todos_vehicle ON todos(vehicle_id);
        CREATE INDEX todos_appointment ON todos(appointment_id);
        CREATE TRIGGER todos_status AFTER UPDATE OF status ON appointments WHEN NEW.status <> OLD.status BEGIN
            UPDATE todos SET done_at = CASE WHEN NEW.status = 'Abgesagt' THEN NULL ELSE COALESCE(done_at, datetime('now', 'localtime')) END, version = version + 1
                WHERE appointment_id = NEW.id; END;
        CREATE TRIGGER todos_lost BEFORE DELETE ON appointments WHEN OLD.status = 'Geplant' AND OLD.date >= date('now', 'localtime') BEGIN
            UPDATE todos SET done_at = NULL, version = version + 1 WHERE appointment_id = OLD.id; END;
        ",
        // Stand der Software auf dem Raspberry Pi, vom Gerät selbst gemeldet
        15 => "
        CREATE TABLE screen_software (screen_id INTEGER PRIMARY KEY REFERENCES screens(id) ON DELETE CASCADE,
            version TEXT NOT NULL, hash TEXT NOT NULL, state TEXT NOT NULL, at INTEGER NOT NULL);
        ",
    ];
    if ((int) $p->query('PRAGMA user_version')->fetchColumn() >= max(array_keys($steps))) {
        return;
    }
    // Sperre holen und erneut prüfen, falls zwei Aufrufe gleichzeitig kommen.
    // Fremdschlüssel ruhen dabei, sonst löscht der Neuaufbau einer Tabelle abhängige Daten (geht nur außerhalb der Transaktion).
    $p->exec('PRAGMA foreign_keys = OFF');
    $p->exec('BEGIN IMMEDIATE');
    try {
        $broken = count($p->query('PRAGMA foreign_key_check')->fetchAll());
        $have = (int) $p->query('PRAGMA user_version')->fetchColumn();
        foreach ($steps as $nr => $sql) {
            if ($nr > $have) {
                $p->exec($sql);
                $p->exec("PRAGMA user_version = $nr");
            }
        }
        if (count($p->query('PRAGMA foreign_key_check')->fetchAll()) > $broken) {
            throw new RuntimeException('Datenbank-Update abgebrochen: Verknüpfungen passen nicht.');
        }
        $p->exec('COMMIT');
    } catch (Throwable $e) {
        $p->exec('ROLLBACK');
        throw $e;
    } finally {
        $p->exec('PRAGMA foreign_keys = ON');
    }
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function row(string $sql, array $params = []): ?array
{
    return q($sql, $params)->fetch() ?: null;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function val(string $sql, array $params = []): mixed
{
    return q($sql, $params)->fetchColumn();
}

/** Führt mehrere Änderungen ganz oder gar nicht aus. */
function transaction(callable $fn): mixed
{
    db()->exec('BEGIN IMMEDIATE');
    try {
        $r = $fn();
        db()->exec('COMMIT');
        return $r;
    } catch (Throwable $e) {
        db()->exec('ROLLBACK');
        throw $e;
    }
}

function setting(string $key, string $default = ''): string
{
    $v = val('SELECT value FROM settings WHERE key = ?', [$key]);
    return $v === false ? $default : (string) $v;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function audit(string $action, string $entity = '', ?int $id = null, ?int $user = null): void
{
    q('INSERT INTO audit (at, user_id, action, entity, entity_id) VALUES (?, ?, ?, ?, ?)',
        [now(), $user ?? (current_user()['id'] ?? null), $action, $entity, $id]);
}

/** Schreibt eine konsistente Kopie der Datenbank, auch im laufenden Betrieb. */
function backup_to(string $file): void
{
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    try {
        q('VACUUM INTO ?', [$tmp]);
        chmod($tmp, 0600);
        rename($tmp, $file);
    } finally {
        @unlink($tmp);
    }
}

/** Fristen aus dem Löschkonzept: Protokoll 12 Monate, Nachweise über Löschung und Auskunft 3 Jahre. */
function cleanup(): void
{
    q("DELETE FROM audit WHERE at < ? AND (action NOT IN ('Gelöscht', 'Datenauskunft') OR at < ?)",
        [date('Y-m-d H:i:s', strtotime('-12 months')), date('Y-m-d H:i:s', strtotime('-3 years'))]);
    // Termine von Personen, die nie als Kunde erfasst wurden
    q('DELETE FROM appointments WHERE customer_id IS NULL AND date < ?', [date('Y-m-d', strtotime('-12 months'))]);
    q('DELETE FROM todos WHERE done_at < ?', [date('Y-m-d H:i:s', strtotime('-12 months'))]);
    // Antworten je Person nach drei Jahren aus der Statistik nehmen
    $old = date('Y-m-d', strtotime('-3 years'));
    q('DELETE FROM stat_answers WHERE appointment_id IN (SELECT id FROM stat_dates WHERE date < ?)', [$old]);
    q('UPDATE stat_dates SET creator = NULL WHERE date < ? AND creator IS NOT NULL', [$old]);
    // Fotos für den Fernseher, falls eines wegen eines Abbruchs liegen blieb
    foreach (glob(data_dir() . '/tvfotos/*.jpg') ?: [] as $f) {
        if (filemtime($f) < time() - 86400) {
            @unlink($f);
        }
    }
}

/** Ein Backup pro Tag, ältere als 30 Tage werden entfernt. Gibt den Dateinamen zurück. */
function backup_daily(): string
{
    $file = data_dir() . '/backups/werkstatt-' . date('Y-m-d') . '.sqlite';
    if (!is_file($file)) {
        backup_to($file);
    }
    foreach (glob(data_dir() . '/backups/werkstatt-*.sqlite') ?: [] as $old) {
        if (preg_match('/(\d{4}-\d\d-\d\d)\.sqlite$/', $old, $m) && $m[1] < date('Y-m-d', strtotime('-30 days'))) {
            unlink($old);
        }
    }
    return $file;
}
