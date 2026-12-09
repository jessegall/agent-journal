<?php

/*
 * Plays one generation of a recorded kept provider on a Unix socket: where the recording read a line it reads the
 * journal's next line, and where it wrote one it writes the same line back. Usage: provider-replay.php <socket>
 * <recording> <generation>.
 */

declare(strict_types=1);

[, $socket, $recording, $generation] = $argv;

$entries = [];

foreach (file($recording, FILE_IGNORE_NEW_LINES) as $recorded) {
    $entry = json_decode($recorded, true);
    $isPlayed = $entry['generation'] === $generation && in_array($entry['direction'], ['in', 'out'], true);

    if ($isPlayed) {
        $entries[] = $entry;
    }
}

$server = stream_socket_server("unix://{$socket}");
$connection = stream_socket_accept($server, 30);

foreach ($entries as $entry) {
    $isRead = $entry['direction'] === 'in';

    if ($isRead && fgets($connection) === false) {
        exit(0);
    }

    if (! $isRead) {
        fwrite($connection, $entry['line']."\n");
    }
}

while (fgets($connection) !== false) {
    // The provider stays until the journal closes its stdio.
}
