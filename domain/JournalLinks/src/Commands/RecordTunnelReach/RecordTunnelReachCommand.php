<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelReach;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Data\TunnelReachData;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Keeps what the journal got at the public address of a tunnel.
 *
 * @extends JournalTunnelCommand<null>
 */
#[InternalCommand]
final readonly class RecordTunnelReachCommand extends JournalTunnelCommand
{
    public function __construct(
        #[Target(JournalTunnel::class)]
        public string $tunnelId,
        public TunnelReachData $data,
    ) {}
}
