<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class RunStatus extends Dto
{
    public function __construct(
        public readonly LifecycleStatus $lifecycle,
        public readonly CaptureStatus $captureState,
        public readonly CarbonImmutable|null $startedAt = null,
        public readonly CarbonImmutable|null $endedAt = null,
    ) {}
}
