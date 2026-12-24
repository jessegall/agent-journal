<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CancelJournalInvite;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalInvite;

#[Handles(CancelJournalInviteCommand::class)]
final readonly class CancelJournalInviteHandler extends CommandHandler
{
    /**
     * Closes the invite.
     */
    public function handle(JournalInvite $invite): JournalInvite
    {
        $invite->cancel();

        return $invite;
    }
}
