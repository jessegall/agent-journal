<?php

declare(strict_types=1);

// The one way out of the browser when it pictures an address: a proxy that connects only to the container's own
// loopback and to public addresses, on the address it checked. It prints the port it listens on. Its argument is
// `own` when the address asked for is the container's own loopback; only then is loopback open.

require __DIR__.'/route.php';

$isOwnOpen = ($argv[1] ?? null) === 'own';

$server = stream_socket_server('tcp://127.0.0.1:0');

if ($server === false) {
    exit(1);
}

echo parse_url('tcp://'.stream_socket_get_name($server, false), PHP_URL_PORT), "\n";

$pairs = [];
$waiting = [];
$next = 0;

while (true) {
    $read = [$server, ...array_values($waiting), ...array_column($pairs, 0)];
    $none = null;

    if (! stream_select($read, $none, $none, null)) {
        continue;
    }

    foreach ($read as $stream) {
        if ($stream === $server) {
            $client = stream_socket_accept($server, 5);

            if ($client !== false) {
                stream_set_timeout($client, 5);
                $waiting[] = $client;
            }

            continue;
        }

        $at = array_search($stream, $waiting, true);

        if ($at !== false) {
            unset($waiting[$at]);

            $upstream = Reach::open($stream, $isOwnOpen);

            if ($upstream === null) {
                fclose($stream);
            } else {
                $pairs[$next++] = [$stream, $upstream];
                $pairs[$next++] = [$upstream, $stream];
            }

            continue;
        }

        foreach ($pairs as $key => [$from, $to]) {
            if ($from !== $stream) {
                continue;
            }

            $bytes = fread($from, 65536);

            if (! $bytes || ! Reach::send($to, $bytes)) {
                fclose($from);
                fclose($to);

                // The two ways of one connection stand under an even number and the one after it.
                unset($pairs[$key], $pairs[$key ^ 1]);
            }

            break;
        }
    }
}
