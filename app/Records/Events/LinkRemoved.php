<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * A link between two records was removed. Listeners inside the transaction that removed it answer it, so whatever
 * rested on that exact link ends with it. A link made again between the same records has a new id.
 */
#[TransactionListenerConsent]
final readonly class LinkRemoved implements LinkEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $linkId,
    ) {}
}
