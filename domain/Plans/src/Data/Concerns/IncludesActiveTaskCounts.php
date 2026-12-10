<?php

declare(strict_types=1);

namespace Domain\Plans\Data\Concerns;

use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesActiveTaskCounts
{
    #[Computed]
    public int $blockedTasks {
        get => $this->progress->blocked;
    }

    #[Computed]
    public int $startedTasks {
        get => $this->progress->started;
    }
}
