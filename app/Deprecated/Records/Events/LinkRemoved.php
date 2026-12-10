<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Records\Events\LinkEvent;

/**
 * A link between two records was removed. Listeners inside the transaction that removed it answer it, so whatever
 * rested on that exact link ends with it. A link made again between the same records has a new id.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class LinkRemoved implements LinkEvent
{
    public function __construct(
        public string $linkId,
    ) {}
}
