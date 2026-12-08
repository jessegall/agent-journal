<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRestart;

use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Docks the restart in the chat of whoever asked it with the agent, and records its chat mark in the same transaction,
 * so the chat never shows one without the other; with no such chat nothing is shown.
 */
final readonly class DockRestartHandler extends ChatCommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(AgentResolver::HOLDING_RESTART)]
        private AgentResolver $agent,

        #[Optional]
        #[Scoped(ChatResolver::ADDRESSED_TO, ChatResolver::WITHOUT_SCRIPT_EDITOR, reset: true, members: 'memberGroup')]
        private ChatResolver $chat,

    ) {}

    /**
     * @return Generator<int, DockSourceCommand|CreateChatMessageCommand, mixed, void>
     */
    public function handle(DockRestartCommand $command): Generator
    {
        $restart = $this->agent->resolve()->restarts->findOrFail($command->restartId);

        $existing = $this->chat->resolve();

        if ($existing->isEmpty()) {
            return;
        }

        $chat = $existing->get()->id;

        yield new DockSourceCommand($chat, $restart);
        yield CreateChatMessageCommand::of($chat, $restart, ChatMessageType::Event);
    }
}
