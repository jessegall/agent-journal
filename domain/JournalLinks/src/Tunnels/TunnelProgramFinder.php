<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use Domain\JournalLinks\Enums\TunnelProvider;

/**
 * Finds the program of a service.
 */
final readonly class TunnelProgramFinder
{
    public function __construct(private TunlerProgram $tunler, private NgrokProgram $ngrok) {}

    /**
     * The program that opens a tunnel of the service.
     */
    public function programOf(TunnelProvider $provider): TunnelProgram
    {
        return match ($provider) {
            TunnelProvider::Tunler => $this->tunler,
            TunnelProvider::Ngrok => $this->ngrok,
        };
    }
}
