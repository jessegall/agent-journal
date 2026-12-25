<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteOwnersNotified;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(NoteOwnersNotifiedCommand::class)]
final readonly class NoteOwnersNotifiedHandler extends CommandHandler
{
    /**
     * Notes it on the tunnel.
     */
    public function handle(JournalTunnel $tunnel): void
    {
        $tunnel->noteOwnersNotified();
    }
}
