<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Dialogs;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\InviteJournalContentData;
use Domain\JournalLinks\Data\JournalInviteItemData;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\InviteAddress;
use Override;

/**
 * Invites another journal to a new chat, beside the invites of the user that still work.
 */
#[DialogComponent('components/dialog/InviteJournalDialog')]
final readonly class InviteJournalDialog implements PageDialog
{
    public function __construct(
        private InviteAddress $address,
        private CurrentActor $current,
        private JournalOwners $owners,
        private ActorUserReader $users,
        private DialogRequest $request,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): InviteJournalContentData
    {
        $actor = $this->current->actor();
        $actorIds = $this->users->idsUnder($actor->actorId());
        $invites = JournalInvite::query()->forActorIds($actorIds)->open()->newestFirst()->get();
        $settingsHref = Option::when($this->owners->includes($actor), route(TunnelsSection::ROUTE));

        return InviteJournalContentData::from([
            'title' => __('journal-links.invite.title'),
            'address' => $this->address->written(),
            'isPublic' => $this->address->isPublic(),
            'invites' => JournalInviteItemData::collect($invites->all()),
            'settingsHref' => $settingsHref,
            'label' => $this->labelFor($actorIds),
        ]);
    }

    /**
     * The name of the ended chat the user invites to again; empty for a new one, or for a chat of somebody else.
     *
     * @param  list<string>  $actorIds
     * @return string
     */
    private function labelFor(array $actorIds): string
    {
        return $this->request->findRecordId()
            ->flatMap(static fn (string $id): Option => (
                JournalLink::query()->letInFor($actorIds)->whereKey($id)->option()
            ))
            ->flatMap(static fn (JournalLink $link): Option => $link->inbox_id)
            ->flatMap($this->inboxes->findById(...))
            ->map(static fn (InboxContract $inbox): string => $inbox->label)
            ->getOrElse('');
    }
}
