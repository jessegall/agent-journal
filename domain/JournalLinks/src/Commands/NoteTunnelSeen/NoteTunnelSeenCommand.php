<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteTunnelSeen;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Keeps that the program of a tunnel is alive now.
 *
 * @extends JournalTunnelCommand<null>
 */
#[InternalCommand]
final readonly class NoteTunnelSeenCommand extends JournalTunnelCommand
{
    public function __construct(
        #[Target(JournalTunnel::class)]
        public string $tunnelId,
    ) {}
}
