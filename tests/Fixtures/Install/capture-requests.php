<?php

declare(strict_types=1);

// Stands where the app and the programs behind a door stand: it keeps the head of each request and lets it pass.
[, $port, $file] = $argv;

$server = stream_socket_server("tcp://127.0.0.1:{$port}");

echo "listening\n";

while ($client = stream_socket_accept($server, 60)) {
    $head = '';
    $length = 0;

    while (($line = fgets($client)) !== false && $line !== "\r\n") {
        $head .= $line;

        if (stripos($line, 'Content-Length:') === 0) {
            $length = (int) substr($line, 15);
        }
    }

    file_put_contents($file, "{$head}\n", FILE_APPEND);

    while ($length > 0 && ($chunk = fread($client, min($length, 65536))) !== false && $chunk !== '') {
        $length -= strlen($chunk);
    }

    fwrite($client, "HTTP/1.1 204 No Content\r\nConnection: close\r\n\r\n");
    fclose($client);
}
