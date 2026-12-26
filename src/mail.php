<?php
declare(strict_types=1);

function send_mail(string $to, string $subject, string $body): void
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Ungültige Empfängeradresse');
    }
    if (config('mail_log') !== '') { // nur zum Entwickeln
        file_put_contents(config('mail_log'), "To: $to\nSubject: $subject\n\n$body\n----\n", FILE_APPEND);
        return;
    }
    $from = config('mail_from');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('mail_from fehlt in config.php');
    }
    $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
    $headers = [
        'From: ' . $enc(config('site_name')) . " <$from>",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(12)) . strrchr($from, '@') . '>',
    ];
    $data = chunk_split(base64_encode($body));
    if (config('smtp_host') === '') {
        if (!mail($to, $enc($subject), $data, implode("\r\n", $headers), '-f' . escapeshellarg($from))) {
            throw new RuntimeException('PHP mail() hat die Nachricht abgelehnt');
        }
        return;
    }
    smtp_send($from, $to, implode("\r\n", array_merge($headers, ["To: <$to>", 'Subject: ' . $enc($subject)])) . "\r\n\r\n" . $data);
}

function smtp_send(string $from, string $to, string $message): void
{
    $port = (int) config('smtp_port');
    $sock = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . config('smtp_host') . ":$port", $no, $err, 10);
    if (!$sock) {
        throw new RuntimeException("Mailserver nicht erreichbar: $err");
    }
    stream_set_timeout($sock, 15);
    $cmd = function (?string $line, int $expect) use ($sock): string {
        if ($line !== null) {
            fwrite($sock, "$line\r\n");
        }
        $all = '';
        do {
            $r = fgets($sock, 1024);
            if ($r === false) {
                throw new RuntimeException('Mailserver hat die Verbindung beendet');
            }
            $all .= $r;
        } while (isset($r[3]) && $r[3] === '-');
        if ((int) $r !== $expect) {
            throw new RuntimeException('Mailserver meldet: ' . trim($r));
        }
        return $all;
    };
    $helo = 'EHLO ' . (parse_url(base_url(), PHP_URL_HOST) ?: 'localhost');
    $cmd(null, 220);
    $caps = $cmd($helo, 250);
    if ($port !== 465 && stripos($caps, 'STARTTLS') !== false) {
        $cmd('STARTTLS', 220);
        if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('Verschlüsselung zum Mailserver fehlgeschlagen');
        }
        $cmd($helo, 250);
    } elseif ($port !== 465 && config('smtp_user') !== '') {
        throw new RuntimeException('Mailserver bietet keine Verschlüsselung an, Passwort wird nicht gesendet');
    }
    if (config('smtp_user') !== '') {
        $cmd('AUTH LOGIN', 334);
        $cmd(base64_encode(config('smtp_user')), 334);
        $cmd(base64_encode(config('smtp_pass')), 235);
    }
    $cmd("MAIL FROM:<$from>", 250);
    $cmd("RCPT TO:<$to>", 250);
    $cmd('DATA', 354);
    $cmd(rtrim($message) . "\r\n.", 250);
    fwrite($sock, "QUIT\r\n");
    fclose($sock);
}
