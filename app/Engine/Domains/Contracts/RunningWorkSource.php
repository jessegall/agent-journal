<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * Work of a domain that is going on now and that an update waits for, such as copying a project's files.
 */
interface RunningWorkSource
{
    /**
     * One line per piece of work that goes on now; none while nothing runs.
     *
     * @return list<string>
     */
    public function runningWork(): array;
}
