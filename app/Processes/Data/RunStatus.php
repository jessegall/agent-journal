<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class RunStatus extends Data
{
    public function __construct(
        public readonly LifecycleStatus $lifecycle,
        public readonly CaptureStatus $captureState,
        public readonly CarbonImmutable|null $startedAt,
        public readonly CarbonImmutable|null $endedAt,
    ) {}
}
