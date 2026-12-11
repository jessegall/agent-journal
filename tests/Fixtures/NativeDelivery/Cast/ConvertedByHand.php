<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Cast;

use Carbon\CarbonImmutable;

/**
 * Converts the status and the time by hand, which the deadline's declared types already cast.
 */
final class ConvertedByHand
{
    public function deadline(string $status, string $at): Deadline
    {
        return Deadline::from([
            'status' => DeadlineStatus::from($status),
            'at' => CarbonImmutable::parse($at),
        ]);
    }
}
