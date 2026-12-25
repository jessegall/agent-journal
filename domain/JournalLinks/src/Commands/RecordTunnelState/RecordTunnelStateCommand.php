<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelState;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Resources\JournalTunnelResource;

/**
 * Keeps how a tunnel is by what its program printed. Another address than before ends the chats that know the old one.
 *
 * @extends JournalTunnelCommand<JournalTunnelResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class RecordTunnelStateCommand extends JournalTunnelCommand
{
    public function __construct(
        #[Target(JournalTunnel::class)]
        public string $tunnelId,
        public TunnelReading $reading,
    ) {}
}
