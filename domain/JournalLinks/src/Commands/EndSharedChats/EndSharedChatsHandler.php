<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndSharedChats;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Commands\CancelJournalInvite\CancelJournalInviteCommand;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Generator;

#[Handles(EndSharedChatsCommand::class)]
final readonly class EndSharedChatsHandler extends CommandHandler
{
    /**
     * Ends the chats and withdraws the invites. A chat somebody here joined goes on, as it uses the address of the other.
     *
     * @return Generator<mixed, EndJournalLinkCommand|CancelJournalInviteCommand>
     */
    public function handle(): Generator
    {
        foreach (JournalLink::query()->openAs(JournalLinkRole::Host)->pluck('id') as $linkId) {
            yield new EndJournalLinkCommand($linkId, LinkEnding::Moved);
        }

        foreach (JournalInvite::query()->open()->pluck('id') as $inviteId) {
            yield new CancelJournalInviteCommand($inviteId);
        }
    }
}
