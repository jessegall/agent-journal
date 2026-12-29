<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteTunnelSeen;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(NoteTunnelSeenCommand::class)]
final readonly class NoteTunnelSeenHandler extends CommandHandler
{
    /**
     * Keeps when the program was seen.
     */
    public function handle(JournalTunnel $tunnel): void
    {
        $tunnel->noteSeen();
    }
}
