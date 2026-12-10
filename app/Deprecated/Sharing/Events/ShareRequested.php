<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Support\ShareFact;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * An agent proposed sharing a record; the owner may approve it. Raised after the transaction committed; a replay or a
 * no-op raises
 * none.
 *
 * @deprecated
 */
final readonly class ShareRequested implements ShareEvent
{
    public function __construct(public ShareFact $share) {}
}
