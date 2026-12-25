<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteOwnersTold;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(NoteOwnersToldCommand::class)]
final readonly class NoteOwnersToldHandler extends CommandHandler
{
    /**
     * Notes it on the tunnel.
     */
    public function handle(JournalTunnel $tunnel): void
    {
        $tunnel->noteOwnersTold();
    }
}
