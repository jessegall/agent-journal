<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Support\ShareFact;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * A share that failed to open is to be opened again.
 *
 * @deprecated
 */
final readonly class ShareRetried implements ShareEvent
{
    public function __construct(public ShareFact $share) {}
}
