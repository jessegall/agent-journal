<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Child;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Starts the agent, then opens the chat between the starter and it, in one transaction.
 */
final readonly class StartAgentChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, StartAgentCommand|StartChatCommand, string, string>
     */
    public function handle(StartAgentChatCommand $command): Generator
    {
        $agentId = (yield from Child::run(new StartAgentCommand($command->start)))->get();

        $members = [
            $command->dispatchedBy(),
            ActorReference::forAgent($agentId),
        ];

        return (yield from Child::run(new StartChatCommand($members)))->get();
    }
}
