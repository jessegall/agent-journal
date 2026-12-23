<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use App\Engine\States\Attributes\ForActor;
use Domain\Core\Inboxes\Events\MessageRead;

/**
 * Lets a state go of what it keeps of a message its agent read.
 */
trait ForgetsReadMessages
{
    /**
     * Lets go of what the state keeps of the message.
     */
    abstract private function forgetMessage(string $messageId): void;

    /**
     * Lets go of what the state keeps of a message the agent read.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forgetMessage($event->messageId);
        }

        return [];
    }
}
