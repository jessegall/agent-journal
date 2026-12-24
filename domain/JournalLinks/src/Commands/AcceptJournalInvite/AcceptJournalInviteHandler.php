<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\AcceptJournalInvite;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ChatHostFinder;
use Domain\JournalLinks\Support\JournalName;
use Domain\JournalLinks\Support\LocalMemberReader;

#[Handles(AcceptJournalInviteCommand::class)]
final readonly class AcceptJournalInviteHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private ChatHostFinder $hosts,
        private JournalName $name,
        private LocalMemberReader $members,
        private ActorResolver $actors,
    ) {}

    /**
     * Makes the shared chat; a journal that tries again with the same key, since the first answer was lost, gets the
     * same answer and no second chat.
     */
    public function handle(JournalInvite $invite, AcceptRequestData $data): AcceptResponseData
    {
        foreach ($invite->journalLink()->option() as $link) {
            if ($link->isOpenedBy($data->key) && ! $link->hasEnded()) {
                return $this->responseOf($invite, $link);
            }
        }

        $invite->assertOpen();

        return $this->responseOf($invite, $this->openedLink($invite, $data));
    }

    /**
     * The link of the new chat, with everyone of the other journal in it; refused when who made the invite is gone.
     */
    private function openedLink(JournalInvite $invite, AcceptRequestData $data): JournalLink
    {
        $host = $this->hosts
            ->of($invite->actor_id)
            ->getOrThrow(JournalLinkRefused::inviteClosed(InviteRefusal::Cancelled));

        $inbox = $this->inboxes->createFor($host->owner, $invite->label, $host->members);
        $inviter = $this->actors->actorOf($invite->actor_id);
        $link = JournalLink::createForHost($inviter, $inbox, $data->link());

        $invite->assignJournalLink($link);

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        return $link;
    }

    /**
     * What the other journal gets of the chat.
     */
    private function responseOf(JournalInvite $invite, JournalLink $link): AcceptResponseData
    {
        return AcceptResponseData::ofLink(
            $link->id,
            $this->name->toContract(),
            $this->members->of($link),
            $invite->label,
        );
    }
}
