<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use Carbon\CarbonImmutable;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * The old reads and lifecycle rows of a share were pruned, and counted on it.
 *
 * @deprecated
 */
final readonly class SharePruned implements ShareEvent
{
    public function __construct(public string $shareId, public CarbonImmutable $at) {}
}
