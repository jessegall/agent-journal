<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Settings;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use App\Http\Support\OwnerCheck;
use Domain\JournalLinks\Data\JournalInviteItemData;
use Domain\JournalLinks\Data\SharedChatsData;
use Domain\JournalLinks\Events\JournalInviteEvent;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Http\Dialogs\JoinJournalDialog;
use Domain\JournalLinks\Http\Support\SharedChatReader;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\InviteAddress;
use Override;

/**
 * The chats and open invites of the user, above the settings of shared chats.
 */
#[Dialog(InviteJournalDialog::class, JoinJournalDialog::class)]
final readonly class SharedChatsBlock implements DomainSettingsBlock
{
    public function __construct(
        private CurrentActor $current,
        private ActorUserReader $users,
        private OwnerCheck $owner,
        private InviteAddress $address,
        private SharedChatReader $chats,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/shared/SharedChats');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): Option
    {
        $actorIds = $this->users->idsUnder($this->current->actor()->actorId());
        $isReachable = $this->address->isPublic();
        $invites = JournalInvite::query()->forActorIds($actorIds)->open()->newestFirst()->get();

        return new Some(SharedChatsData::from([
            'isReachable' => $isReachable,
            'tunnelsHref' => Option::when($this->owner->passes(), route(TunnelsSection::ROUTE)),
            'join' => PageActionData::dialog(
                __('journal-links.frontend.join.send'),
                DialogReferenceData::to(JoinJournalDialog::class),
            ),
            'invite' => PageActionData::dialog(
                __('journal-links.invite.title'),
                DialogReferenceData::to(InviteJournalDialog::class),
            ),
            'chats' => $this->chats->chatsOf($actorIds, $isReachable),
            'invites' => JournalInviteItemData::collect($invites->all()),
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [JournalLinkEvent::class, JournalInviteEvent::class, JournalTunnelEvent::class];
    }
}
