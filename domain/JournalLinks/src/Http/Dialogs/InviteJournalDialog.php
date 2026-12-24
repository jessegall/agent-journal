<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\JournalLinks\Data\InviteJournalContentData;
use Domain\JournalLinks\Data\JournalInviteItemData;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\PublicAddress;
use Override;

/**
 * Invites another journal to a new chat, beside the invites of the user that still work.
 */
#[DialogComponent('components/dialog/InviteJournalDialog')]
final readonly class InviteJournalDialog implements PageDialog
{
    public function __construct(private PublicAddress $address, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): InviteJournalContentData
    {
        $invites = JournalInvite::query()->forActor($this->current->actor())->open()->newestFirst()->get();

        return new InviteJournalContentData(
            __('journal-links.invite.title'),
            $this->address->written(),
            $this->address->isPublic(),
            array_values(JournalInviteItemData::collect($invites->all())),
        );
    }
}
