<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * A message's delivery moved: it arrived in its agent's session, its delivery failed, or a retry queued it again.
 */
#[TransactionListenerConsent]
final readonly class MessageDeliveryChanged implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $messageId,
        public string $inboxId,
    ) {}
}
