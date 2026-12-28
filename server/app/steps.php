<?php
declare(strict_types=1);

// Anleitungen (Service-Reset und Tipps) stehen als einfacher Text in der Datenbank, eine Zeile je Punkt:
//   ## Abschnitt     - Unterpunkt (auch -> oder •)     ! Achtung     1. Schritt
// Ohne Zeichen davor ist die Zeile beim Service-Reset ein Schritt und beim Tipp normaler Text.
// Der Editor in app.js (stepParse) verwendet dieselben Regeln.

/** @return array<array{string,string}> Art (h, s, u, w, t) und Text je Punkt */
function steps_parse(string $text, bool $reset): array
{
    $out = [];
    $gap = true;
    $step = false; // Unterpunkt ohne Schritt davor
    foreach (explode("\n", str_replace("\r", '', $text)) as $line) {
        $line = trim($line);
        if ($line === '') {
            $gap = true;
            continue;
        }
        [$type, $rest] = match (true) {
            (bool) preg_match('/^#{1,3}\s+(.+)$/u', $line, $m) => ['h', $m[1]],
            (bool) preg_match('/^(?:(?:->|=>|→|•)\s*|[-–*]\s+)(.+)$/u', $line, $m) => ['u', $m[1]],
            (bool) preg_match('/^!\s+(.+)$/u', $line, $m) => ['w', $m[1]],
            (bool) preg_match('/^\d{1,2}[.)]\s+(.+)$/u', $line, $m) => ['s', $m[1]],
            default => [$reset ? 's' : 't', $line],
        };
        if ($type === 'u' && $reset && !$step) {
            $type = 's';
        }
        $step = $type === 's' || ($step && $type !== 'h');
        if ($type === 't' && !$gap && $out && $out[count($out) - 1][0] === 't') {
            $out[count($out) - 1][1] .= "\n$rest";
        } else {
            $out[] = [$type, $rest];
        }
        $gap = false;
    }
    return $out;
}

/** „Zeit -> 0“ mit Pfeil und hervorgehobenem Wert */
function step_text(string $s): string
{
    $parts = preg_split('/\s*(?:(?<![<-])->|(?<!<)=>|→)\s*/u', $s);
    $last = array_pop($parts);
    // Geschütztes Leerzeichen, damit der Wert nicht allein in der nächsten Zeile steht
    return implode('', array_map(fn ($p) => h($p) . " →\u{a0}", $parts)) . ($parts && $last !== '' ? '<b class="value">' . h($last) . '</b>' : text($last));
}

function steps_count(string $text): int
{
    return count(array_filter(steps_parse($text, true), fn ($x) => $x[0] === 's'));
}

/** Die Nummern laufen über alle Abschnitte weiter, damit sie zu „Schritt 4 von 7“ am Fernseher passen. */
function steps_html(string $text, bool $reset): string
{
    $html = '';
    $open = ''; // offene Liste: s = Schritte, u = Punkte
    $nr = 0;
    $end = function () use (&$html, &$open): void {
        $html .= ['' => '', 's' => '</li></ol>', 'u' => '</ul>'][$open];
        $open = '';
    };
    foreach (steps_parse($text, $reset) as [$type, $s]) {
        $s = step_text($s);
        if ($type === 's') {
            if ($open !== 's') {
                $end();
                $html .= '<ol start="' . ($nr + 1) . '">';
            }
            $html .= ($open === 's' ? '</li>' : '') . "<li>$s";
            $open = 's';
            $nr++;
        } elseif ($open === 's' && $type === 'u') {
            $html .= "<div class=\"sub\">$s</div>";
        } elseif ($open === 's' && $type === 'w') {
            $html .= "<div class=\"care\"><strong>Achtung:</strong> $s</div>";
        } elseif ($type === 'u') {
            $html .= ($open === 'u' ? '' : '<ul>') . "<li class=\"point\">$s</li>";
            $open = 'u';
        } else {
            $end();
            $html .= match ($type) {
                'h' => "<h2>$s</h2>",
                'w' => "<p class=\"care\"><strong>Achtung:</strong> $s</p>",
                default => "<p>$s</p>",
            };
        }
    }
    $end();
    return $html;
}
