<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteOwnersNotified;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Keeps that the owners of the journal were notified of the closed tunnel, until it is open again.
 *
 * @extends JournalTunnelCommand<null>
 */
#[InternalCommand]
final readonly class NoteOwnersNotifiedCommand extends JournalTunnelCommand
{
    public function __construct(
        #[Target(JournalTunnel::class)]
        public string $tunnelId,
    ) {}
}
