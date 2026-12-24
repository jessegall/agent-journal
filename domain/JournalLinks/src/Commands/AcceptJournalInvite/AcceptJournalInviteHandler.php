<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\AcceptJournalInvite;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\AcceptAnswerData;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ChatHosts;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\JournalName;
use Domain\JournalLinks\Support\LocalMembers;

#[Handles(AcceptJournalInviteCommand::class)]
final readonly class AcceptJournalInviteHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private ChatHosts $hosts,
        private JournalName $name,
        private LocalMembers $members,
        private ActorResolver $actors,
    ) {}

    /**
     * Makes the shared chat; a journal that asks again with the same key, since the first answer was lost, gets the same
     * answer and no second chat.
     */
    public function handle(JournalInvite $invite, AcceptRequestData $data): AcceptAnswerData
    {
        foreach ($invite->journalLink()->option() as $link) {
            if ($link->isOpenedBy($data->key) && ! $link->hasEnded()) {
                return $this->answerOf($invite, $link);
            }
        }

        $invite->assertOpen();

        return $this->answerOf($invite, $this->openedLink($invite, $data));
    }

    /**
     * The link of the new chat, with everyone of the other journal in it; refused when who made the invite is gone.
     */
    private function openedLink(JournalInvite $invite, AcceptRequestData $data): JournalLink
    {
        $host = $this->hosts
            ->of($invite->actor_id)
            ->getOrThrow(JournalLinkRefused::inviteClosed(InviteRefusal::Withdrawn));
        $inbox = $this->inboxes->createFor($host->owner, $invite->label, $host->members);
        $maker = $this->actors->actorOf($invite->actor_id);
        $link = JournalLink::createForHost($maker, $inbox, $data->link());

        $invite->useFor($link);

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        return $link;
    }

    /**
     * What the other journal is told of the chat.
     */
    private function answerOf(JournalInvite $invite, JournalLink $link): AcceptAnswerData
    {
        return new AcceptAnswerData(
            $link->id,
            new JournalNameData($this->name->value()),
            $this->members->of($link),
            $invite->label,
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_KINDS,
        );
    }
}
