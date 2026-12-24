<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\NewChatEntrySource;
use Domain\Chat\Data\NewChatEntryData;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Http\Dialogs\JoinJournalDialog;
use Override;

/**
 * Starts a chat with someone in another journal: by inviting it, or by joining it with its link.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[Dialog(InviteJournalDialog::class, JoinJournalDialog::class)]
final readonly class SharedChatEntrySource implements NewChatEntrySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entries(): array
    {
        return [
            NewChatEntryData::from([
                'label' => __('journal-links.invite.title'),
                'icon' => Icon::Invite,
                'dialog' => DialogReferenceData::to(InviteJournalDialog::class),
            ]),
            NewChatEntryData::from([
                'label' => __('journal-links.frontend.join.title'),
                'icon' => Icon::Link,
                'dialog' => DialogReferenceData::to(JoinJournalDialog::class),
            ]),
        ];
    }
}
