<?php

declare(strict_types=1);

namespace App\Api\Processes;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * How far a run is for the observer waiting on it: whether it has ended, whether it may go on past the wait, and how
 * many seconds of that wait are left from its real start.
 */
#[MapName(SnakeCaseMapper::class)]
final class RunProgress extends Data
{
    public function __construct(
        public readonly bool $hasEnded,
        public readonly bool $isTimed,
        public readonly int $foregroundSecondsLeft,
        public readonly bool $hasMovedOn,
        public readonly int $readerSecondsLeft = 0,
    ) {}
}
