<?php

declare(strict_types=1);

namespace Domain\Projects\Models\Concerns;

use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Refuses what may not happen while work goes on.
 */
trait AssertsNoRunningWork
{
    /**
     * Refuses while other work goes on in it.
     */
    public function assertNoWork(): void
    {
        if ($this->hasRunningOperations()) {
            throw ProjectRefused::folderBusy();
        }
    }
}
