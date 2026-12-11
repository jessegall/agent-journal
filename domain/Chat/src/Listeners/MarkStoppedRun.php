<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;

/**
 * Marks a chat's agent as stopped as soon as someone asks its run to stop.
 */
final readonly class MarkStoppedRun
{
    public function __construct(private ChatStore $chats) {}

    /**
     * Creates the stopped mark in the chat the run works for; a run for anything else gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        foreach (ChatStore::chatIdOfSubject($stop->subject) as $inboxId) {
            $mark = new CreateChatMarkData($inboxId, ChatMarkType::Stopped);
            $this->chats->createMark($stop->actorId, $mark);
        }
    }
}
