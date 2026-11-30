<?php

declare(strict_types=1);

namespace App\Api\Processes;

use Spatie\LaravelData\Data;

/**
 * The number a run goes on under, or none when it ended before it moved and its result answers instead.
 */
final class MovedOutput extends Data
{
    public function __construct(public readonly int|null $number) {}
}
