<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\WithdrawJournalInvite;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalInvite;

#[Handles(WithdrawJournalInviteCommand::class)]
final readonly class WithdrawJournalInviteHandler extends CommandHandler
{
    /**
     * Closes the invite.
     */
    public function handle(JournalInvite $invite): JournalInvite
    {
        $invite->withdraw();

        return $invite;
    }
}
