<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Cast;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A deadline whose status and time Spatie casts from their plain values.
 */
final class Deadline extends Data
{
    public function __construct(
        public readonly DeadlineStatus $status,
        public readonly CarbonImmutable $at,
    ) {}
}
