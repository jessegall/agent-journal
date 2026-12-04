<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptAvailable;

/**
 * An actor read a message for the first time.
 */
#[TransactionListenerConsent]
final readonly class MessageRead implements MessageEvent, ScriptAvailable
{
    use DefersUntilCommit;

    public function __construct(
        public string $messageId,
        public string $inboxId,
        public ActorReference $reader,
    ) {}
}
