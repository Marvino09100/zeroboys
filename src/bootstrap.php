<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';

// Interne Schlüssel. Namen, Adressen und Texte je Sprache stehen in lang/*.php.
const CATEGORIES = ['easter-eggs', 'cheats', 'geheimnisse', 'tipps', 'waffen-und-autos', 'tresor-codes', 'sammelobjekte'];
const TRUST = ['mehrere', 'einzeln', 'uneinig'];

function config(string $key): string
{
    static $c = null;
    if ($c === null) {
        $defaults = ['base_url' => '', 'site_name' => 'ZeroBoys', 'timezone' => 'Europe/Berlin', 'admin_email' => '',
            'mail_from' => '', 'smtp_host' => '', 'smtp_port' => '465', 'smtp_user' => '', 'smtp_pass' => '', 'mail_log' => '',
            'languages' => 'de,en', 'openai_key' => '', 'openai_model' => 'gpt-4o-mini',
            'openai_url' => 'https://api.openai.com/v1/chat/completions',
            'cron_key' => '', 'db_path' => ROOT . '/data/site.sqlite'];
        $file = getenv('ZB_CONFIG') ?: ROOT . '/config.php';
        $c = array_merge($defaults, is_file($file) ? require $file : []);
    }
    return (string) $c[$key];
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    if (config('base_url') !== '') {
        return rtrim(config('base_url'), '/');
    }
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with(config('base_url'), 'https://');
}

function slugify(string $s): string
{
    $s = strtr(mb_strtolower($s), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', '&' => ' und ', '$' => '', '’' => '', "'" => '']);
    $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return $s === '' ? 'eintrag' : substr($s, 0, 80);
}

/** Aktive Sprachen, Deutsch ist immer die Ausgangssprache. */
function languages(): array
{
    static $l = null;
    return $l ??= array_values(array_unique(array_merge(['de'], array_filter(
        array_map('trim', explode(',', config('languages'))),
        fn($c) => preg_match('/^[a-z]{2}$/', $c) && is_file(ROOT . "/lang/$c.php")
    ))));
}

function lang(?string $set = null): string
{
    static $l = 'de';
    return $set === null ? $l : ($l = $set);
}

function strings(string $lang): array
{
    static $all = [];
    return $all[$lang] ??= require ROOT . "/lang/$lang.php";
}

/** Text der Oberfläche; {platzhalter} werden ersetzt. */
function t(string $key, array $vars = [], ?string $lang = null): string
{
    $s = strings($lang ?? lang())[$key] ?? strings('de')[$key];
    foreach ($vars as $k => $v) {
        $s = str_replace('{' . $k . '}', (string) $v, $s);
    }
    return $s;
}

function cat(string $key, ?string $lang = null): array
{
    return strings($lang ?? lang())['cats'][$key];
}

/** Adresse in einer Sprache: Deutsch ohne Kürzel, sonst /en/... */
function url(string $path = '/', ?string $lang = null): string
{
    $lang ??= lang();
    return $lang === 'de' ? $path : "/$lang" . ($path === '/' ? '/' : $path);
}

function cat_url(string $key, ?string $lang = null): string
{
    return url('/' . cat($key, $lang)['slug'], $lang);
}

function code_steps(string $code): array
{
    $arrows = ['U' => '↑', 'D' => '↓', 'L' => '←', 'R' => '→'];
    return array_map(fn($c) => [$arrows[$c], t("dir_$c")], str_split($code));
}

function is_dpad(string $code): bool
{
    return (bool) preg_match('/^[UDLR]{4,}$/', $code);
}

function entry_url(array $en, ?string $lang = null): string
{
    return cat_url($en['category'], $lang) . '/' . $en['slug'];
}

function format_date(string $iso): string
{
    return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone(config('timezone')))->format(t('date_format'));
}

function now(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function http_url(string $u): bool
{
    return (bool) preg_match('~^https?://[^\s<>"]+$~i', $u);
}

function render(string $view, array $vars = [], string $layout = 'layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require ROOT . "/views/$view.php";
    $content = ob_get_clean();
    $hero = $GLOBALS['hero'] ?? null; // Kopfbereich in voller Breite, von der Ansicht gesetzt
    require ROOT . "/views/$layout.php";
}

date_default_timezone_set(config('timezone'));
require __DIR__ . '/db.php';
require __DIR__ . '/entries.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/translator.php';
require __DIR__ . '/scanner.php';
require __DIR__ . '/spots.php';
