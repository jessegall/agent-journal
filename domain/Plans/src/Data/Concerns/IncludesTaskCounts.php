<?php

declare(strict_types=1);

namespace Domain\Plans\Data\Concerns;

use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesTaskCounts
{
    #[Computed]
    public int $finishedTasks {
        get => $this->progress->finished;
    }

    #[Computed]
    public int $cancelledTasks {
        get => $this->progress->cancelled;
    }

    #[Computed]
    public int $totalTasks {
        get => $this->progress->total;
    }
}
