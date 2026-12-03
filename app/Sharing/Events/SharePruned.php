<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;
use Carbon\CarbonImmutable;

/**
 * The old reads and lifecycle rows of a share were pruned, and counted on it.
 */
final readonly class SharePruned implements ShareEvent
{
    use DefersUntilCommit;

    public function __construct(public string $shareId, public CarbonImmutable $at) {}
}
