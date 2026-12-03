<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * A message was sent into an inbox, as a reply to its target message when it has one.
 */
#[TransactionListenerConsent]
final readonly class MessageSent implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $messageId,
        public string $inboxId,
        public int $number,
        public string|null $targetMessageId,
        public ActorReference $sender,
    ) {}
}
