<?php

declare(strict_types=1);

/**
 * Forwards connections between a listener and the upstream selected for each client.
 *
 * @param  resource  $server
 * @param  Closure(resource): (resource|null)  $open
 */
function forwardConnections($server, Closure $open): never
{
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

                $upstream = $open($stream);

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
}
