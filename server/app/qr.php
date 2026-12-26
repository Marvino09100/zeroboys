<?php
declare(strict_types=1);

/**
 * QR-Code als SVG (Byte-Modus, Fehlerkorrektur M, Versionen 1 bis 10, höchstens 213 Zeichen).
 * Wird auf dem Server erzeugt, damit das Geheimnis der Authenticator-App keinen fremden Dienst erreicht.
 */
function qr_svg(string $data): string
{
    // Version => [Korrekturbytes je Block, Datenbytes je Block, Lage der Ausrichtungsmuster]
    $specs = [
        1 => [10, [16], []], 2 => [16, [28], [6, 18]], 3 => [26, [44], [6, 22]], 4 => [18, [32, 32], [6, 26]],
        5 => [24, [43, 43], [6, 30]], 6 => [16, [27, 27, 27, 27], [6, 34]], 7 => [18, [31, 31, 31, 31], [6, 22, 38]],
        8 => [22, [38, 38, 39, 39], [6, 24, 42]], 9 => [22, [36, 36, 36, 37, 37], [6, 26, 46]], 10 => [26, [43, 43, 43, 43, 44], [6, 28, 50]],
    ];
    foreach ($specs as $ver => [$ec, $blocks, $align]) {
        $cap = array_sum($blocks);
        $lenBits = $ver < 10 ? 8 : 16;
        if (4 + $lenBits + 8 * strlen($data) <= 8 * $cap) {
            break;
        }
        if ($ver === 10) {
            throw new LengthException('Zu viele Daten für den QR-Code.');
        }
    }
    // Datenbytes
    $bits = '0100' . str_pad(decbin(strlen($data)), $lenBits, '0', STR_PAD_LEFT);
    foreach (str_split($data) as $c) {
        $bits .= sprintf('%08b', ord($c));
    }
    $bits .= str_repeat('0', min(4, 8 * $cap - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $bytes = array_map('bindec', str_split($bits, 8));
    for ($i = 0; count($bytes) < $cap; $i++) {
        $bytes[] = $i % 2 ? 0x11 : 0xEC;
    }
    // Reed-Solomon über GF(256)
    $mul = function (int $a, int $b): int {
        for ($r = 0; $b; $b >>= 1) {
            if ($b & 1) {
                $r ^= $a;
            }
            $a = ($a << 1) ^ ($a & 128 ? 0x11D : 0);
        }
        return $r;
    };
    $gen = array_fill(0, $ec, 0);
    $gen[$ec - 1] = 1;
    for ($i = 0, $root = 1; $i < $ec; $i++, $root = $mul($root, 2)) {
        for ($j = 0; $j < $ec; $j++) {
            $gen[$j] = $mul($gen[$j], $root) ^ ($gen[$j + 1] ?? 0);
        }
    }
    $db = $eb = [];
    $pos = 0;
    foreach ($blocks as $n) {
        $d = array_slice($bytes, $pos, $n);
        $pos += $n;
        $rem = array_fill(0, $ec, 0);
        foreach ($d as $b) {
            $f = $b ^ array_shift($rem);
            $rem[] = 0;
            foreach ($gen as $j => $g) {
                $rem[$j] ^= $mul($g, $f);
            }
        }
        $db[] = $d;
        $eb[] = $rem;
    }
    $stream = '';
    foreach ([[$db, max($blocks)], [$eb, $ec]] as [$set, $n]) {
        for ($i = 0; $i < $n; $i++) {
            foreach ($set as $b) {
                $stream .= isset($b[$i]) ? sprintf('%08b', $b[$i]) : '';
            }
        }
    }
    // Feste Muster
    $size = 17 + 4 * $ver;
    $m = []; // [Zeile][Spalte] => bool, gesetzt = belegt
    $square = function (int $cy, int $cx, int $r, array $dark) use (&$m, $size): void {
        for ($y = -$r; $y <= $r; $y++) {
            for ($x = -$r; $x <= $r; $x++) {
                if ($cy + $y >= 0 && $cy + $y < $size && $cx + $x >= 0 && $cx + $x < $size) {
                    $m[$cy + $y][$cx + $x] = in_array(max(abs($x), abs($y)), $dark, true);
                }
            }
        }
    };
    for ($i = 0; $i < $size; $i++) {
        $m[6][$i] = $m[$i][6] = $i % 2 === 0;
    }
    foreach ([[3, 3], [3, $size - 4], [$size - 4, 3]] as [$y, $x]) {
        $square($y, $x, 4, [0, 1, 3]);
    }
    foreach ($align as $y) {
        foreach ($align as $x) {
            if (!($y === 6 && $x === 6 || $y === 6 && $x === $size - 7 || $y === $size - 7 && $x === 6)) {
                $square($y, $x, 2, [0, 2]);
            }
        }
    }
    $fmt = 0x5412; // Stufe M, Maske 0
    for ($i = 0; $i < 15; $i++) {
        $on = (bool) ($fmt >> $i & 1);
        [$y, $x] = match (true) { $i < 6 => [$i, 8], $i === 6 => [7, 8], $i === 7 => [8, 8], $i === 8 => [8, 7], default => [8, 14 - $i] };
        $m[$y][$x] = $on;
        $i < 8 ? $m[8][$size - 1 - $i] = $on : $m[$size - 15 + $i][8] = $on;
    }
    $m[$size - 8][8] = true;
    if ($ver >= 7) {
        for ($i = 0, $rem = $ver; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $info = $ver << 12 | $rem;
        for ($i = 0; $i < 18; $i++) {
            $a = $size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $m[$a][$b] = $m[$b][$a] = (bool) ($info >> $i & 1);
        }
    }
    // Daten im Zickzack von rechts unten einfüllen, mit Maske 0
    $n = 0;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($v = 0; $v < $size; $v++) {
            $y = (($right + 1) & 2) === 0 ? $size - 1 - $v : $v;
            foreach ([$right, $right - 1] as $x) {
                if (!isset($m[$y][$x])) {
                    $m[$y][$x] = (($stream[$n++] ?? '0') === '1') !== (($x + $y) % 2 === 0);
                }
            }
        }
    }
    $path = '';
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            if ($m[$y][$x]) {
                $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
            }
        }
    }
    $s = $size + 8;
    return "<svg viewBox=\"0 0 $s $s\" role=\"img\" aria-label=\"QR-Code für die Authenticator-App\" shape-rendering=\"crispEdges\"><rect width=\"$s\" height=\"$s\" fill=\"#fff\"/><path d=\"$path\" fill=\"#000\"/></svg>";
}
