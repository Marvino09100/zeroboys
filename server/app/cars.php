<?php
declare(strict_types=1);

// Liste der Hersteller und Modelle: public/assets/cars.json, eine Zeile je Hersteller, a = andere Schreibweisen, m = Modelle.
// Die Liste hilft beim Ausfüllen und vereinheitlicht die Schreibweise. Andere Eingaben bleiben erlaubt.
// Quellen: eigene Zusammenstellung, auto-parts-db (MIT), abgeglichen mit Fahrzeugregister Traficom (Finnland, CC BY 4.0,
// gefiltert und umbenannt), EEA (CC BY 4.0), RDW (Niederlande).

/** Vergleich ohne Groß/klein, Akzente, Leer- und Satzzeichen. Dieselbe Regel steht in app.js. */
function car_key(string $s): string
{
    return preg_replace('/[^a-z0-9]/', '', str_replace('+', 'plus', fold($s))) ?? '';
}

function car_list(): array
{
    static $list = null;
    return $list ??= json_decode((string) file_get_contents(dirname(__DIR__) . '/public/assets/cars.json'), true, 8, JSON_THROW_ON_ERROR);
}

/** Schreibweise => Hersteller, z. B. vw => Volkswagen */
function car_makes(): array
{
    static $keys = null;
    if ($keys === null) {
        $keys = [];
        foreach (car_list() as $name => $c) {
            foreach ([$name, ...$c['a']] as $x) {
                $keys[car_key((string) $x)] = (string) $name;
            }
        }
    }
    return $keys;
}

function car_make(?string $make): string
{
    return car_makes()[car_key((string) $make)] ?? (string) $make;
}

/** Bekannte Modelle in einheitlicher Schreibweise. Unbekannte und mehrdeutige Angaben bleiben, wie sie sind. */
function car_model(?string $make, ?string $model): string
{
    static $all = [];
    $model = (string) $model;
    $make = car_make($make);
    if ($model === '' || !isset(car_list()[$make])) {
        return $model;
    }
    if (!isset($all[$make])) {
        $all[$make] = [];
        foreach (car_list()[$make]['m'] as $m) {
            $k = car_key($m);
            $all[$make][$k] = isset($all[$make][$k]) ? null : $m; // Corsa E und Corsa-e nicht verwechseln
        }
    }
    foreach (car_list()[$make]['m'] as $m) {
        if (mb_strtolower($m) === mb_strtolower($model)) {
            return $m;
        }
    }
    $find = fn (string $s) => $all[$make][car_key($s)] ?? null;
    if ($hit = $find($model)) {
        return $hit;
    }
    // „VW Golf“ oder „Mazda3“: Hersteller vor dem Modell weglassen, sofern der Rest bekannt ist
    foreach (car_makes() as $k => $name) {
        if ($name === $make && str_starts_with(car_key($model), (string) $k) && ($hit = $all[$make][substr(car_key($model), strlen((string) $k))] ?? null)) {
            return $hit;
        }
    }
    if (preg_match('/^(.*\D)([1-9])$/u', $model, $m) && ($hit = $find($m[1] . ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'][(int) $m[2]]))) {
        return $hit; // Golf 7 => Golf VII
    }
    if (preg_match('/^(\p{L})[- ]?class$/iu', $model, $m) && ($hit = $find("$m[1]-Klasse"))) {
        return $hit;
    }
    // Bekannter Anfang mit Zusatz, z. B. „golf 1.9 tdi“: nur den Anfang angleichen
    $words = explode(' ', $model);
    for ($n = count($words) - 1; $n > 0; $n--) {
        $start = implode(' ', array_slice($words, 0, $n));
        if (preg_match('/[\p{L}\d+!]$/u', $start) && ($hit = $find($start))) {
            return $hit . ' ' . implode(' ', array_slice($words, $n));
        }
    }
    return $model;
}
