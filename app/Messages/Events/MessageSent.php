<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;

/**
 * A message was sent into an inbox, as a reply to its target message when it has one.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class MessageSent implements MessageEvent
{
    public function __construct(
        public string $messageId,
        public string $inboxId,
        public int $number,
        public string|null $targetMessageId,
        public ActorReference $sender,
    ) {}
}
