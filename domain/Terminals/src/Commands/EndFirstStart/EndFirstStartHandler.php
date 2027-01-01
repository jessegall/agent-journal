<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndFirstStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Terminals\Data\TerminalStartFailureData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(EndFirstStartCommand::class)]
final readonly class EndFirstStartHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Ends the wait of a chat that still waits; nothing for any other chat.
     */
    public function handle(EndFirstStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        if (! $terminalChat->isWaitingForFirstStart()) {
            return $terminalChat->asResource();
        }

        foreach ($command->reason as $reason) {
            $terminalChat->refuseStart(TerminalStartFailureData::from(['reason' => $reason]));
        }

        if ($command->reason->isEmpty()) {
            $terminalChat->stopWantedStart();
        }

        // A deleted chat has no inbox left to report in.
        if ($this->inboxes->findMany(InboxFilters::all()->only($terminalChat->inbox_id))->isEmpty()) {
            return $terminalChat->asResource();
        }

        $this->agents->reportFailedStart(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $command->reason->getOrElse(__('terminals.chat_notice.first_start_stopped')),
            new Some(StartStep::WaitForMachine),
        );

        return $terminalChat->asResource();
    }
}
