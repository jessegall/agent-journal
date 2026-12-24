<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\FinishJoining;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\AcceptAnswerData;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ChatHosts;

#[Handles(FinishJoiningCommand::class)]
final readonly class FinishJoiningHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands, private InboxesApi $inboxes, private ChatHosts $hosts) {}

    /**
     * Opens the chat for who joined, with everyone of the other journal in it.
     */
    public function handle(JournalLink $link, AcceptAnswerData $data): JournalLink
    {
        if ($link->state->isNot(JournalLinkState::Joining)) {
            return $link;
        }

        $host = $this->hosts->of($link->actor_id)->getOrThrow(JournalLinkRefused::nobodyToJoin());
        $inbox = $this->inboxes->createFor($host->owner, $data->safeLabel(), $host->members);

        $link->join($inbox, $data->host());

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        return $link;
    }
}
