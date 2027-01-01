<?php

declare(strict_types=1);

// The gate connects to public addresses and, for an explicitly local screenshot, the agent's loopback.
require __DIR__.'/route.php';
require __DIR__.'/proxy.php';

$job = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$host = (string) parse_url($job['shots'][0]['address'], PHP_URL_HOST);
$isOwnOpen = Reach::isWrittenLoopback($host);
$socket = $argv[2];

if (file_exists($socket) && ! unlink($socket)) {
    exit(1);
}

umask(0007);
$server = stream_socket_server("unix://{$socket}");

if ($server === false) {
    exit(1);
}

echo "ready\n";

forwardConnections($server, static fn ($client) => Reach::open($client, $isOwnOpen));
