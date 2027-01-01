<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectChatOfEndedRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use App\Engine\Sessions\RunSightingLog;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Data\TerminalStartFailureData;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\WakingWriters;
use Domain\Terminals\Support\WantedStarts;
use Generator;

#[Handles(DisconnectChatOfEndedRunCommand::class)]
final readonly class DisconnectChatOfEndedRunHandler extends CommandHandler
{
    public function __construct(
        private RunSightingLog $sightings,
        private WakingWriters $writers,
        private WantedStarts $wanted,
        private AgentsApi $agents,
    ) {}

    /**
     * Disconnects the chat when it is still connected on the run that ended, as seen on the locked chat. A start no
     * program made is taken back, and what still waits for a program that was already quiet is wanted again.
     *
     * @param  DisconnectChatOfEndedRunCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, DisconnectTerminalChatCommand, mixed, TerminalChat>
     */
    public function handle(DisconnectChatOfEndedRunCommand $command, TerminalChat $terminalChat): Generator
    {
        foreach (MachineAgent::query()->forRun($command->endedRunId)->option() as $run) {
            $run->markEnded();
        }

        if ($terminalChat->isConnectedOn($command->endedRunId)) {
            // No program holds the old login now, however the terminal ended.
            if ($terminalChat->account_change_wait->isDefined()) {
                $this->takeChosenAccount($terminalChat);
            }

            $isLost = $this->isStartLost($terminalChat);
            // A terminal its user closes is still open here; one that crashed or slept went quiet first.
            $wasQuiet = ! $terminalChat->isOpen();

            // What follows needs the chat disconnected now: the yielded command runs only once this one is done.
            $terminalChat->disconnect();

            yield new DisconnectTerminalChatCommand($command->terminalChatId);

            if ($isLost) {
                $this->takeBack($terminalChat);
            } elseif ($wasQuiet) {
                $this->wantForUnread($terminalChat);
            }
        }

        return $terminalChat;
    }

    /**
     * Puts the agent of the chat on the account that was chosen for it while its program was open.
     */
    private function takeChosenAccount(TerminalChat $chat): void
    {
        foreach ($this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id)) as $agent) {
            $this->agents->takeChosenAccount($agent->id);
        }
    }

    /**
     * Whether the run a program took gave no sign and no reason of its own; a sign that came is kept.
     */
    private function isStartLost(TerminalChat $chat): bool
    {
        if (! $chat->isAwaitingFirstSign()) {
            return false;
        }

        if ($this->sightings->seenAmong([$chat->driver_run_id]) === []) {
            return true;
        }

        $chat->keepFirstSign();

        return false;
    }

    /**
     * Wants the lost start again and notifies its machine, or says in the chat that it could not start.
     */
    private function takeBack(TerminalChat $chat): void
    {
        $reason = __('terminals.chat_notice.start_unanswered');

        $chat->loseStart(TerminalStartFailureData::from(['reason' => $reason]));

        if ($chat->start_wanted_since->isEmpty()) {
            if ($chat->awaits_first_start) {
                $this->agents->reportFailedStart(
                    $chat->agent_actor_id,
                    $chat->inbox_id,
                    $reason,
                    new Some(StartStep::StartDriver),
                );
            }

            return;
        }

        $this->notifyMachine($chat);

        if ($chat->awaits_first_start) {
            $this->agents->awaitMachineStart($chat->agent_actor_id, $chat->inbox_id, $chat->machine_name);
        }
    }

    /**
     * Wants a start for a message that waits unread from somebody who may start the agent.
     */
    private function wantForUnread(TerminalChat $chat): void
    {
        $writerIds = $this->writers->unreadWriterIdsIn($chat->inbox_id, $chat->agent_actor_id);

        if ($writerIds === [] || ! $this->writers->mayWake($chat, $chat->inbox_id, $writerIds)) {
            return;
        }

        $chat->wantStart();

        if ($chat->start_wanted_since->isDefined()) {
            $this->notifyMachine($chat);
        }
    }

    /**
     * Notes on its machine that the chat waits for a start.
     */
    private function notifyMachine(TerminalChat $chat): void
    {
        foreach ($chat->machine_mark as $mark) {
            $this->wanted->note($mark, $chat->startableFrom());
        }
    }
}
