<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;

/**
 * Marks a chat's agent as stopped when its run ends while the chat still shows it at work, as a stopped turn does.
 */
final readonly class MarkStoppedRun
{
    public function __construct(private ChatStore $chats) {}

    /**
     * Creates the stopped mark in the run's chat when the agent there still shows at work; none otherwise.
     */
    public function handle(DriverRunEnded $end): void
    {
        $workingChat = ChatStore::chatOfSubject($end->subject)->filter($this->chats->isAgentWorkingIn(...));

        foreach ($workingChat as $inboxId) {
            $mark = new CreateChatMarkData($inboxId, ChatMarkType::Stopped);
            $this->chats->createMark($end->actorId, $mark);
        }
    }
}
