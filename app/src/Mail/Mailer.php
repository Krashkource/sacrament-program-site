<?php
declare(strict_types=1);

namespace SPM\Mail;

use SPM\Core\Config;
use SPM\Core\Crypto;
use SPM\Core\Settings;

/**
 * Sends plain-text email through PHP's mail() or an SMTP server.
 *
 * The SMTP client is built in (no outside library): it supports implicit TLS (port 465),
 * STARTTLS (port 587) and AUTH LOGIN/PLAIN, and verifies the server's certificate.
 * With config "mail_log_only" => true (development and tests), messages are written to
 * storage/logs/mail.log instead of being sent.
 */
final class Mailer
{
    private static string $lastError = '';

    /**
     * Stricter check for the sender address: it is passed to the server's mail program,
     * so only plain characters are allowed.
     */
    public static function validSender(string $v): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9._+-]{0,63}@[A-Za-z0-9][A-Za-z0-9.-]{0,189}$/D', $v)
            && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function lastError(): string
    {
        return self::$lastError;
    }

    public static function send(string $to, string $subject, string $body): bool
    {
        self::$lastError = '';
        $to = self::cleanAddress($to);
        $subject = self::cleanHeader($subject);
        if ($to === '') {
            self::$lastError = 'Invalid recipient address.';
            return false;
        }
        $from = self::cleanAddress(Settings::get('mail_from'));
        $fromName = self::cleanHeader(Settings::get('mail_from_name'));
        if (!self::validSender($from)) {
            $host = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $from = 'no-reply@' . ($host ?: 'localhost');
        }
        if (Config::get('mail_log_only')) {
            $line = sprintf("[%s] To: %s | Subject: %s\n%s\n---\n", gmdate('c'), $to, $subject, $body);
            file_put_contents(SPM_ROOT . '/storage/logs/mail.log', $line, FILE_APPEND | LOCK_EX);
            return true;
        }
        return Settings::get('mail_method') === 'smtp'
            ? self::sendSmtp($from, $fromName, $to, $subject, $body)
            : self::sendPhp($from, $fromName, $to, $subject, $body);
    }

    private static function headers(string $from, string $fromName, string $to, string $subject, bool $withToSubject): array
    {
        $fromHeader = $fromName !== '' ? self::encodeWord($fromName) . " <$from>" : $from;
        $h = [
            'From: ' . $fromHeader,
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@') ?: '@localhost', 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'Auto-Submitted: auto-generated',
        ];
        if ($withToSubject) {
            array_unshift($h, 'To: ' . $to, 'Subject: ' . self::encodeWord($subject));
        }
        return $h;
    }

    private static function sendPhp(string $from, string $fromName, string $to, string $subject, string $body): bool
    {
        $ok = @mail($to, self::encodeWord($subject), self::normalize($body),
            implode("\r\n", self::headers($from, $fromName, $to, $subject, false)), '-f' . $from);
        if (!$ok) {
            self::$lastError = 'PHP mail() reported a failure. Your host may not allow it; try SMTP.';
        }
        return $ok;
    }

    private static function sendSmtp(string $from, string $fromName, string $to, string $subject, string $body): bool
    {
        $host = Settings::get('smtp_host');
        $port = (int) Settings::get('smtp_port');
        $secure = Settings::get('smtp_secure');
        $user = Settings::get('smtp_user');
        $passEnc = Settings::get('smtp_pass_enc');
        $pass = $passEnc !== '' ? (Crypto::decrypt($passEnc) ?? '') : '';
        if ($host === '' || $port <= 0) {
            self::$lastError = 'SMTP server and port are not set.';
            return false;
        }
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $target = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            self::$lastError = "Could not connect to $host:$port ($errstr).";
            return false;
        }
        stream_set_timeout($fp, 15);
        try {
            self::expect($fp, 220);
            $ehloHost = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
            $caps = self::cmd($fp, "EHLO $ehloHost", 250);
            if ($secure === 'tls') {
                self::cmd($fp, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new \RuntimeException('Could not start TLS encryption.');
                }
                $caps = self::cmd($fp, "EHLO $ehloHost", 250);
            }
            if ($user !== '') {
                if (stripos($caps, 'AUTH') !== false && stripos($caps, 'PLAIN') !== false) {
                    self::cmd($fp, 'AUTH PLAIN ' . base64_encode("\0$user\0$pass"), 235);
                } else {
                    self::cmd($fp, 'AUTH LOGIN', 334);
                    self::cmd($fp, base64_encode($user), 334);
                    self::cmd($fp, base64_encode($pass), 235);
                }
            }
            self::cmd($fp, "MAIL FROM:<$from>", 250);
            self::cmd($fp, "RCPT TO:<$to>", [250, 251]);
            self::cmd($fp, 'DATA', 354);
            $msg = implode("\r\n", self::headers($from, $fromName, $to, $subject, true)) . "\r\n\r\n" . self::normalize($body);
            // Dot-stuffing: lines starting with "." get an extra ".".
            $msg = preg_replace('/^\./m', '..', $msg);
            self::cmd($fp, $msg . "\r\n.", 250);
            self::cmd($fp, 'QUIT', 221);
            return true;
        } catch (\RuntimeException $e) {
            self::$lastError = $e->getMessage();
            return false;
        } finally {
            fclose($fp);
        }
    }

    /** @param resource $fp */
    private static function cmd($fp, string $line, int|array $expect): string
    {
        fwrite($fp, $line . "\r\n");
        return self::expect($fp, $expect);
    }

    /** @param resource $fp */
    private static function expect($fp, int|array $expect): string
    {
        $resp = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $resp .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($resp, 0, 3);
        if (!in_array($code, (array) $expect, true)) {
            $safe = preg_replace('/[^\x20-\x7E]/', ' ', trim($resp));
            throw new \RuntimeException('Mail server said: ' . substr($safe, 0, 200));
        }
        return $resp;
    }

    private static function normalize(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        return str_replace("\n", "\r\n", wordwrap($body, 900, "\n", true));
    }

    /** Remove anything that could inject extra headers. */
    private static function cleanHeader(string $v): string
    {
        return trim(preg_replace('/[\r\n\t\0]+/', ' ', $v));
    }

    private static function cleanAddress(string $v): string
    {
        $v = self::cleanHeader($v);
        return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '';
    }

    private static function encodeWord(string $v): string
    {
        return preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
    }
}
