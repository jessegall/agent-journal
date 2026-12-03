<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Support\Time\Contracts\ServerClock;

/**
 * Admits a reader to a message's work on the locked message. The first decision fixes the path: after an independent
 * grant more readers may take part and a claim loses; after a claim only its holder handles it.
 */
final readonly class MessageWork
{
    public function __construct(private MessageWorkAccess $access, private ServerClock $clock) {}

    /**
     * Whether the reader holds the message's work in the way asked; a replay answers the saved grant and raises
     * nothing more.
     */
    public function admit(string $messageId, ActorReference $reader, ReaderAction $action): bool
    {
        $message = Message::findLockedById($messageId);

        if (! $this->access->allows($message, $reader, $action)) {
            return false;
        }

        $exclusive = $action === ReaderAction::Claim;
        $own = MessageHandling::findOfReader($message->id, $reader);

        if ($own !== null) {
            return $own->exclusive === $exclusive;
        }

        $blocked = $this->isBlocked($exclusive, $message);

        if ($blocked) {
            return false;
        }

        $message->advanceHandlingRevision();
        MessageHandling::create($message, $reader, $exclusive, $this->clock->now());

        return true;
    }

    private function isBlocked(bool $isExclusive, Message $message): bool
    {
        if ($isExclusive) {
            return MessageHandling::isGranted($message->id);
        }

        return MessageHandling::isClaimed($message->id);
    }
}
