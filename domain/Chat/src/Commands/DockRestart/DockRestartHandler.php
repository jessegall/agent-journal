<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRestart;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\AtomicChildren;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Support\ChatCatalogue;
use Generator;

/**
 * Docks the restart in the chat of whoever asked it with the agent, and records its chat mark in the same transaction,
 * so the chat never shows one without the other; with no such chat nothing is shown.
 */
#[AtomicChildren('The docked restart and its chat mark are shown together.')]
final readonly class DockRestartHandler extends ChatCommandHandler
{
    public function __construct(
        private ChatCatalogue $chats,
        private CurrentActor $actors,
        #[Resolver(lock: true)]
        private AgentRestartResolver $agentRestartResolver,
    ) {}

    /**
     * @return Generator<int, DockSourceCommand|CreateChatMessageCommand, mixed, null>
     */
    public function handle(DockRestartCommand $command): Generator
    {
        $restart = $this->agentRestartResolver->all($command->restartId)->one()->resolve();
        $agent = ActorReference::forAgent($restart->agent_id);
        $existing = $this->chats->existingOf([$this->actors->actor(), $agent]);

        if ($existing->isEmpty()) {
            return null;
        }

        $chat = $existing->get()->id;

        yield new DockSourceCommand($chat, $restart);

        yield new CreateChatMessageCommand($chat, $restart, ChatMessageType::Event);

        return null;
    }
}
