<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Cast;

/**
 * Hands the plain status and time to the deadline, which casts them.
 */
final class Passing
{
    public function deadline(string $status, string $at): Deadline
    {
        return Deadline::from(['status' => $status, 'at' => $at]);
    }
}
