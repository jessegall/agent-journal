<?php

declare(strict_types=1);

// Chromium's HTTP proxy listens on the offline container's own loopback and forwards bytes to the gate.
require __DIR__.'/route.php';
require __DIR__.'/proxy.php';

$socket = 'unix:///gate/proxy.sock';
$deadline = hrtime(true) + 2_000_000_000;

// Docker starts the gate first. Give it time to bind before Chromium can send its first request.
while (true) {
    $gate = @stream_socket_client($socket, $code, $message, 1);

    if ($gate !== false) {
        fclose($gate);

        break;
    }

    if (hrtime(true) >= $deadline) {
        exit(1);
    }

    usleep(10_000);
}

$server = stream_socket_server('tcp://127.0.0.1:0');

if ($server === false) {
    exit(1);
}

echo parse_url('tcp://'.stream_socket_get_name($server, false), PHP_URL_PORT), "\n";

forwardConnections($server, static fn () => @stream_socket_client($socket, $code, $message, 1) ?: null);
