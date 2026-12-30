<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

/**
 * The port of the front door a tunnel leads to, which reaches the addresses another journal calls and nothing else. The
 * front door itself stands in .docker/web/Caddyfile, and for a cluster in the Helm chart.
 */
final readonly class TunnelDoor
{
    /**
     * Where the program of a tunnel finds it, on the network of the journal's own services.
     */
    public const string ADDRESS = 'tunnel-door:'.self::PORT;

    public const int PORT = 54707;
}
