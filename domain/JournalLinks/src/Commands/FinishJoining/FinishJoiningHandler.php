<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\FinishJoining;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ChatHostFinder;

#[Handles(FinishJoiningCommand::class)]
final readonly class FinishJoiningHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private ChatHostFinder $hosts,
    ) {}

    /**
     * Opens the chat for who joined, with everyone of the other journal in it.
     */
    public function handle(FinishJoiningCommand $command, JournalLink $link): JournalLink
    {
        if ($link->state->isNot(JournalLinkStatus::Joining)) {
            return $link;
        }

        $data = $command->data;
        $host = $this->hosts->of($link->actor_id)->getOrThrow(JournalLinkRefused::withoutOwner());
        $inbox = $this->inboxes->createFor($host->owner, $data->safeLabel(), $host->members);

        $link->join($inbox, $data->host());

        $this->commands->dispatch(new SyncRemoteMembersCommand($command->linkId, $data->remoteMembers()));

        return $link;
    }
}
