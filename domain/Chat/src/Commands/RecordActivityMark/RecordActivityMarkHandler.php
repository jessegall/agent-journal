<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordActivityMark;

use App\Bus\Attributes\AtomicChildren;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Support\ChatDirectory;
use Generator;

#[AtomicChildren('The mark and the chat line that shows it are made together.')]
final readonly class RecordActivityMarkHandler extends ChatCommandHandler
{
    public function __construct(private ChatDirectory $chats) {}

    /**
     * Keeps the mark and shows it as an event line in each chat the agent takes part in; answers the mark's id.
     *
     * @return Generator<int, CreateChatMessageCommand, string, string>
     */
    public function handle(RecordActivityMarkCommand $command): Generator
    {
        $mark = ActivityMark::create($command->agent, $command->kind, $command->subject);

        foreach ($this->chats->chatIdsOf($command->agent) as $chat) {
            yield new CreateChatMessageCommand($chat, ActivityMark::linkType(), $mark->id, ChatMessageType::Event);
        }

        return $mark->id;
    }
}
