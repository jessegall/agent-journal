<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Messages\MessageHandlingResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

/**
 * Admits a reader to its part in a message's work on the locked message; every reader that takes part gets its own
 * grant, once.
 */
final readonly class MessageWork
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private MessageHandlingResolver $handling,

        // ----------[ Dependencies ]----------

        private MessageWorkAccess $access,
        private ServerClock $clock,

    ) {}

    /**
     * Whether the reader takes part in the message's work; a replay answers the saved grant and raises nothing more.
     */
    public function admit(string $messageId, ActorReference $reader): bool
    {
        $message = MessageResolver::ofId($messageId)->locked()->one()->resolve();

        if (! $this->access->allows($message, $reader, ReaderAction::Participate)) {
            return false;
        }

        if ($this->handling->forMessageAndReader($message->id, $reader)->optional()->resolve()->isDefined()) {
            return true;
        }

        $message->advanceHandlingRevision();
        MessageHandling::create($message, $reader, $this->clock->now());

        return true;
    }
}
