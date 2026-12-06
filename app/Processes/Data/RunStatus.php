<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\CaptureStatus;
use Carbon\CarbonImmutable;

final readonly class RunStatus
{
    public function __construct(
        public LifecycleStatus $lifecycle,
        public CaptureStatus $captureState,
        public CarbonImmutable|null $startedAt,
        public CarbonImmutable|null $endedAt,
    ) {}
}
