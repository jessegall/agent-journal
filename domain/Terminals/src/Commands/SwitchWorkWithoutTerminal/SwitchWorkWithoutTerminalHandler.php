<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\SwitchWorkWithoutTerminal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(SwitchWorkWithoutTerminalCommand::class)]
final readonly class SwitchWorkWithoutTerminalHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Switches it for the chat.
     *
     * @param  SwitchWorkWithoutTerminalCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(SwitchWorkWithoutTerminalCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($terminalChat->agent_actor_id))->get();

        $terminalChat->switchWorkWithoutTerminal($command->data, $agent);

        return $terminalChat->asResource();
    }
}
