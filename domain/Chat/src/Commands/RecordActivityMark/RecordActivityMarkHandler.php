<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordActivityMark;

use App\Actors\DefaultInboxes;
use App\Bus\Attributes\AtomicChildren;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Generator;

#[AtomicChildren('The mark and the chat line that shows it are made together.')]
final readonly class RecordActivityMarkHandler extends ChatCommandHandler
{
    public function __construct(private DefaultInboxes $inboxes) {}

    /**
     * Keeps the mark and shows it in the agent's own chat as an event line; answers the chat message's id.
     *
     * @return Generator<int, CreateChatMessageCommand, string, string>
     */
    public function handle(RecordActivityMarkCommand $command): Generator
    {
        $mark = ActivityMark::create($command->agent, $command->kind, $command->subject);
        $inboxId = $this->inboxes->idOf($command->agent);

        return yield new CreateChatMessageCommand($inboxId, ActivityMark::linkType(), $mark->id, ChatMessageType::Event);
    }
}
