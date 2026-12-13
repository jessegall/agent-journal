<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\ScheduledJob;

/**
 * A domain that has jobs run by the clock.
 */
interface ScheduledJobProvider
{
    /**
     * The domain's jobs, each with how often it runs.
     *
     * @return list<ScheduledJob>
     */
    public function scheduledJobs(): array;
}
