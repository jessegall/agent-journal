<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sharing\Support\ShareFact;

/**
 * A share that failed to open is to be opened again.
 */
final readonly class ShareRetried implements ShareEvent
{
    use DefersUntilCommit;

    public function __construct(public ShareFact $share) {}
}
