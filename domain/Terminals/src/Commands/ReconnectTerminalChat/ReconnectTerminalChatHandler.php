<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\AtApprovedTerminal;
use Domain\Terminals\Dto\TerminalRegistration;
use Domain\Terminals\Models\TerminalChat;
use LogicException;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private DriverRunStore $runs) {}

    /**
     * The run of the terminal: the one it got before by the same registration, or a new one of the agent of the chat.
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        ProjectContract $project,
    ): DriverRunContract {
        $registration = TerminalRegistration::ofReturn($command);

        $runId = $terminalChat->isRegisteredBy($registration)
            ? $terminalChat->driver_run_id
            : $this->goOn($command, $terminalChat, $project, $registration);

        return $this->runs->findOrFailById($runId);
    }

    /**
     * Lets the agent of the chat go on in the terminal, and gives the run it reports to there.
     */
    private function goOn(
        ReconnectTerminalChatCommand $command,
        TerminalChat $chat,
        ProjectContract $project,
        TerminalRegistration $registration,
    ): string {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = new AtApprovedTerminal($chat->id, $project, $command->tokenHash, $command->proof, $registration);

        return $this->agents->resume($place, $agent->id, $chat->inbox_id)
            ->runId
            ->getOrThrow(new LogicException('The agent of a terminal has no run.'));
    }
}
