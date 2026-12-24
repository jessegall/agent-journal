<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use Domain\JournalLinks\Enums\TunnelProvider;

/**
 * Finds the program of a service.
 */
final readonly class TunnelClientFinder
{
    public function __construct(private TunlerClient $tunler, private NgrokClient $ngrok) {}

    /**
     * The program that opens a tunnel of the service.
     */
    public function clientOf(TunnelProvider $provider): TunnelClient
    {
        return match ($provider) {
            TunnelProvider::Tunler => $this->tunler,
            TunnelProvider::Ngrok => $this->ngrok,
        };
    }
}
