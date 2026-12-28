<?php

declare(strict_types=1);

namespace Tests\Fixtures\AgentStarts\src;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Terminals\Models\TerminalChat;

/**
 * A class that starts agents by itself: it makes one, sends the command and binds it to a terminal.
 */
final readonly class SecondStarter
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Starts an agent the old way.
     *
     * @param  CreateAgentData  $data
     * @param  array<string, mixed>  $terminal
     * @return TerminalChat
     */
    public function start(CreateAgentData $data, array $terminal): TerminalChat
    {
        $agent = $this->commands->dispatch(new CreateAgentCommand('an-account', $data));

        $this->commands->dispatch(new StartAgentCommand(new OnServer(), ResumeAgentData::new($agent->id, 'an-inbox')));

        // The chat of its terminal, which only the driver of a terminal makes.
        return TerminalChat::create(...$terminal);
    }
}
