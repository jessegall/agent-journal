<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use Domain\Core\Inboxes\Events\MessageRead;

/**
 * Lets a state go of what it keeps of a message its agent read.
 */
trait ForgetsReadMessages
{
    /**
     * Lets go of what the state keeps of the message.
     */
    abstract private function forgetReadMessage(string $messageId): void;

    /**
     * Lets go of what the state keeps of a message the agent read.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
    public function onMessageRead(MessageRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forgetReadMessage($event->messageId);
        }

        return [];
    }
}
