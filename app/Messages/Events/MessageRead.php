<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Messages\Models\Message;
use App\Support\Data\RecordIdentity;

/**
 * An actor read a message for the first time.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class MessageRead implements MessageEvent
{
    public function __construct(
        public string $messageId,
        public string $inboxId,
        public ActorReference $reader,
    ) {}

    /**
     * The message that was read.
     */
    public function message(): RecordIdentity
    {
        return Message::identityOf($this->messageId);
    }
}
