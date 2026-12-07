<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRestart;

use App\Actors\ActorReference;
use App\Agents\Models\AgentRestart;
use App\Bus\Attributes\Atomic;
use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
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
// ----------[ Scopes ]----------

#[Scoped(Agent::class, [new PredicateScope('holdingRestart', new Bind('restartId'))])]

// ----------[ Attributes ]----------

#[Atomic]
final readonly class DockRestartHandler extends ChatCommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ChatCatalogue $chats,

    ) {}

    /**
     * @return Generator<int, DockSourceCommand|CreateChatMessageCommand, mixed, null>
     */
    public function handle(DockRestartCommand $command): Generator
    {
        $restart = $this->agent->resolve()->restart($command->restartId);
        $agent = ActorReference::forAgent($restart->agent_id);
        $existing = $this->chats->existingOf([$command->actor(), $agent]);

        if ($existing->isEmpty()) {
            return null;
        }

        $chat = $existing->get()->id;

        yield new DockSourceCommand($chat, $restart);
        yield CreateChatMessageCommand::of($chat, $restart, ChatMessageType::Event);

        return null;
    }
}
