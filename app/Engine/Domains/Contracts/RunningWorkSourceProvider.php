<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain whose work an update waits for.
 */
interface RunningWorkSourceProvider
{
    /**
     * The domain's sources of running work.
     *
     * @return list<class-string<RunningWorkSource>>
     */
    public function runningWorkSources(): array;
}
