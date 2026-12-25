<?php
declare(strict_types=1);

/**
 * A small mail sender written by hand (no library).
 * Drivers, chosen in config.php under 'mail' => ['driver' => ...]:
 *   'log'  writes each email to storage/mails/ (development: nothing is sent)
 *   'smtp' talks SMTP directly (AUTH LOGIN, STARTTLS or SSL)
 */
final class Mailer
{
    private array $cfg;

    public function __construct(array $config)
    {
        $this->cfg = ($config['mail'] ?? []) + [
            'driver' => 'log', 'from' => 'no-reply@memodeck.test', 'from_name' => 'MemoDeck',
            'host' => '', 'port' => 587, 'encryption' => 'tls', 'username' => '', 'password' => '',
            'verify_peer' => true, 'timeout' => 10,
        ];
    }

    /** Returns true when the message was handed over (or logged). Never throws. */
    public function send(string $to, string $subject, string $body): bool
    {
        try {
            if (!self::isEmail($to) || !self::isEmail((string)$this->cfg['from'])) {
                throw new InvalidArgumentException('Invalid email address.');
            }
            $message = self::buildMessage((string)$this->cfg['from'], (string)$this->cfg['from_name'], $to, $subject, $body);

            if ($this->cfg['driver'] === 'smtp') {
                $this->sendSmtp($to, $message);
            } else {
                $this->writeLog($to, $message);
            }
            return true;
        } catch (Throwable $ex) {
            error_log('Mailer: ' . $ex->getMessage());
            return false;
        }
    }

    /* ---------- Pure helpers (unit tested) ---------- */

    public static function isEmail(string $address): bool
    {
        return strlen($address) <= 254
            && !preg_match('/[\r\n]/', $address)
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Removes line breaks, so a value can never inject extra headers. */
    public static function clean(string $value): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $value));
    }

    private static function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode(self::clean($text)) . '?=';
    }

    /** Full RFC 5322 message with CRLF line endings. The body is base64, so accents and dots are safe. */
    public static function buildMessage(
        string $from, string $fromName, string $to, string $subject, string $body,
        ?DateTimeImmutable $now = null, ?string $messageId = null
    ): string {
        $now       ??= new DateTimeImmutable('now');
        $messageId ??= bin2hex(random_bytes(12)) . '@memodeck';
        $body = str_replace(["\r\n", "\r"], "\n", $body);

        return implode("\r\n", [
            'From: ' . self::encodeHeader($fromName) . ' <' . self::clean($from) . '>',
            'To: <' . self::clean($to) . '>',
            'Subject: ' . self::encodeHeader($subject),
            'Date: ' . $now->format('r'),
            'Message-ID: <' . self::clean($messageId) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($body), 76, "\r\n")),
        ]) . "\r\n";
    }

    /* ---------- Drivers ---------- */

    private function writeLog(string $to, string $message): void
    {
        $dir = dirname(__DIR__) . '/storage/mails';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create ' . $dir);
        }
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';

        // Store it decoded and readable, so a developer can just open the file and click the link.
        [$headers, $encoded] = explode("\r\n\r\n", $message, 2);
        $readable = $headers . "\r\n\r\n" . base64_decode(str_replace("\r\n", '', $encoded)) . "\n";
        if (file_put_contents($file, $readable) === false) {
            throw new RuntimeException('Cannot write ' . $file);
        }
    }

    private function sendSmtp(string $to, string $message): void
    {
        $host = (string)$this->cfg['host'];
        $port = (int)$this->cfg['port'];
        $enc  = (string)$this->cfg['encryption'];
        if ($host === '') {
            throw new RuntimeException('SMTP host is not configured.');
        }

        $context = stream_context_create(['ssl' => [
            'verify_peer'      => (bool)$this->cfg['verify_peer'],
            'verify_peer_name' => (bool)$this->cfg['verify_peer'],
            'SNI_enabled'      => true,
            'peer_name'        => $host,
        ]]);
        $scheme = $enc === 'ssl' ? 'ssl' : 'tcp';
        $fp = @$this->connectSocket($scheme, $host, $port, (int)$this->cfg['timeout'], $context, $errno, $errstr);
        if ($fp === false) {
            throw new RuntimeException("Cannot connect to $host:$port ($errstr)");
        }
        stream_set_timeout($fp, (int)$this->cfg['timeout']);

        try {
            $this->expect($fp, [220]);
            $this->command($fp, 'EHLO localhost', [250]);

            if ($enc === 'tls') {
                $this->command($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('TLS handshake failed.');
                }
                $this->command($fp, 'EHLO localhost', [250]);
            }

            if ((string)$this->cfg['username'] !== '') {
                $this->command($fp, 'AUTH LOGIN', [334]);
                $this->command($fp, base64_encode((string)$this->cfg['username']), [334]);
                $this->command($fp, base64_encode((string)$this->cfg['password']), [235]);
            }

            $this->command($fp, 'MAIL FROM:<' . self::clean((string)$this->cfg['from']) . '>', [250]);
            $this->command($fp, 'RCPT TO:<' . self::clean($to) . '>', [250, 251]);
            $this->command($fp, 'DATA', [354]);

            // Dot-stuffing: a line starting with "." would end the message early.
            $data = preg_replace('/^\./m', '..', $message);
            fwrite($fp, $data . ".\r\n");
            $this->expect($fp, [250]);
            $this->command($fp, 'QUIT', [221]);
        } finally {
            fclose($fp);
        }
    }

    /** @return resource|false */
    private function connectSocket(string $scheme, string $host, int $port, int $timeout, $context, &$errno, &$errstr)
    {
        return stream_socket_client("$scheme://$host:$port", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    }

    private function command($fp, string $line, array $okCodes): string
    {
        fwrite($fp, $line . "\r\n");
        return $this->expect($fp, $okCodes);
    }

    /** Reads one (possibly multi-line) reply and checks its status code. */
    private function expect($fp, array $okCodes): string
    {
        $reply = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($reply, 0, 3);
        if (!in_array($code, $okCodes, true)) {
            throw new RuntimeException('Unexpected SMTP reply: ' . trim($reply));
        }
        return $reply;
    }
}
