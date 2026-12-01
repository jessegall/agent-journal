<?php

declare(strict_types=1);

namespace App\Api\Processes;

use Spatie\LaravelData\Data;

/**
 * How many streams of a run were recorded as shown to the caller.
 */
final class ShownOutputRecorded extends Data
{
    public function __construct(public readonly int $streams) {}
}
