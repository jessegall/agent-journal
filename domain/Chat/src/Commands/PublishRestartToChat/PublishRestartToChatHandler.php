<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PublishRestartToChat;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\AgentRestart;
use App\Bus\Attributes\AtomicChildren;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Support\ChatDirectory;
use Generator;

/**
 * Docks the restart in the chat of whoever asked it with the agent, and records its chat mark in the same transaction,
 * so the chat never shows one without the other; with no such chat nothing is shown.
 */
#[AtomicChildren('The docked restart and its chat mark are shown together.')]
final readonly class PublishRestartToChatHandler extends ChatCommandHandler
{
    public function __construct(private ChatDirectory $chats, private CurrentActor $actors) {}

    /**
     * @return Generator<int, DockSourceCommand|CreateChatMessageCommand, mixed, null>
     */
    public function handle(PublishRestartToChatCommand $command): Generator
    {
        $restart = AgentRestart::findLocked($command->restartId);
        $agent = ActorReference::forAgent($restart->agent_id);
        $inbox = $this->chats->existingOf([$this->actors->actor(), $agent]);

        if ($inbox === null) {
            return null;
        }

        $chat = $inbox->id;

        yield new DockSourceCommand($chat, AgentRestart::linkType(), $restart->id);

        yield new CreateChatMessageCommand($chat, AgentRestart::linkType(), $restart->id, ChatMessageType::Event);

        return null;
    }
}
