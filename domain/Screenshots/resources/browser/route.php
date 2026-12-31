<?php

declare(strict_types=1);

/**
 * Where one request of the browser may go.
 */
final class Reach
{
    private const int HEAD_LIMIT = 64 * 1024;

    private const int CONNECT_SECONDS = 5;

    /**
     * Reads the request of a new connection and connects it, or answers why not and gives null.
     *
     * @param  resource  $client
     * @param  bool  $isOwnOpen  whether the container's own loopback may be reached
     * @return resource|null
     */
    public static function open($client, bool $isOwnOpen)
    {
        $head = (string) fread($client, 8192);

        while (! str_contains($head, "\r\n\r\n")) {
            $bytes = fread($client, 8192);

            if (! $bytes || strlen($head) > self::HEAD_LIMIT) {
                return null;
            }

            $head .= $bytes;
        }

        [$line, $rest] = explode("\r\n", $head, 2);
        $words = explode(' ', $line);

        if (count($words) < 3) {
            return null;
        }

        [$method, $target] = $words;
        $isTunnel = $method === 'CONNECT';
        $url = parse_url($isTunnel ? "tcp://{$target}" : $target);
        $host = trim((string) ($url['host'] ?? null), '[]');
        $port = (int) ($url['port'] ?? 80);
        $addresses = self::allowedAddresses($host, $isOwnOpen);

        if ($addresses === []) {
            return self::refuse($client, '403 Forbidden', 'private');
        }

        $upstream = self::connect($addresses, $port);

        if ($upstream === null) {
            return self::refuse($client, '502 Bad Gateway', 'unreachable');
        }

        stream_set_timeout($upstream, self::CONNECT_SECONDS);

        if ($isTunnel) {
            self::send($client, "HTTP/1.1 200 Connection established\r\n\r\n");

            return $upstream;
        }

        $path = ($url['path'] ?? '/').(isset($url['query']) ? "?{$url['query']}" : null);

        // One request a connection, so the next one is checked too.
        $headers = preg_grep('/^(proxy-)?connection:/i', explode("\r\n", $rest), PREG_GREP_INVERT);
        $rest = implode("\r\n", $headers);

        self::send($upstream, "{$method} {$path} HTTP/1.1\r\nConnection: close\r\n{$rest}");

        return $upstream;
    }

    /**
     * Writes all the bytes; false when the other side is gone.
     *
     * @param  resource  $stream
     */
    public static function send($stream, string $bytes): bool
    {
        while (strlen($bytes) > 0) {
            $written = @fwrite($stream, $bytes);

            if (! $written) {
                return false;
            }

            $bytes = substr($bytes, $written);
        }

        return true;
    }

    /**
     * Whether the host is written out as the container's own loopback: localhost, a name under it, 127.x or ::1.
     */
    public static function isWrittenLoopback(string $host): bool
    {
        $name = strtolower(rtrim(trim($host, '[]'), '.'));

        if ($name === 'localhost' || str_ends_with($name, '.localhost') || $name === '::1') {
            return true;
        }

        return filter_var($name, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && str_starts_with($name, '127.');
    }

    /**
     * The addresses to connect to for the host. Its own loopback only when written out and open; anything else only
     * when it is a public address, and a name only when every address it has is public.
     *
     * @return list<string>
     */
    public static function allowedAddresses(string $host, bool $isOwnOpen): array
    {
        $name = strtolower(rtrim($host, '.'));

        if (self::isWrittenLoopback($name)) {
            // A server of the container may listen on either loopback address.
            return $isOwnOpen ? ['127.0.0.1', '::1'] : [];
        }

        $addresses = filter_var($name, FILTER_VALIDATE_IP) ? [$name] : (gethostbynamel($name) ?: []);

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                return [];
            }
        }

        return $addresses;
    }

    /**
     * A connection to the first of the addresses that answers.
     *
     * @param  list<string>  $addresses
     * @return resource|null
     */
    private static function connect(array $addresses, int $port)
    {
        foreach ($addresses as $address) {
            $to = str_contains($address, ':') ? "[{$address}]" : $address;
            $upstream = @stream_socket_client("tcp://{$to}:{$port}", $code, $message, self::CONNECT_SECONDS);

            if ($upstream !== false) {
                return $upstream;
            }
        }

        return null;
    }

    /**
     * @param  resource  $client
     */
    private static function refuse($client, string $status, string $reason): null
    {
        $headers = "X-Screenshot-Refused: {$reason}\r\nContent-Length: 0\r\nConnection: close";

        self::send($client, "HTTP/1.1 {$status}\r\n{$headers}\r\n\r\n");

        return null;
    }
}
