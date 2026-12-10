<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources\Concerns;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesRunStatus
{
    use HydratesComputedModelValue;

    #[Computed]
    public LifecycleStatus $lifecycle {
        get => $this->runStatus->lifecycle;
    }

    #[Computed]
    public CaptureStatus $captureState {
        get => $this->runStatus->captureState;
    }

    #[Computed]
    public CarbonImmutable|null $startedAt {
        get => $this->runStatus->startedAt;
    }

    #[Computed]
    public CarbonImmutable|null $endedAt {
        get => $this->runStatus->endedAt;
    }
}
