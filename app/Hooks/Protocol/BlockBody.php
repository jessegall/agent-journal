<?php

declare(strict_types=1);

namespace App\Hooks\Protocol;

use App\Agents\Drivers\Enums\DriverStopDecision;
use Spatie\LaravelData\Data;

/**
 * A reply that blocks: a held stop asks the driver to go on, a blocked prompt is not sent. It carries the one reason
 * the agent reads.
 */
final class BlockBody extends Data
{
    public function __construct(
        public readonly DriverStopDecision $decision,
        public readonly string $reason,
    ) {}
}
