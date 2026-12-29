<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

/**
 * The files that the script that connects a machine puts on it.
 */
interface MachineWorkerFiles
{
    /**
     * The script of the worker that takes the machine's work.
     */
    public function worker(): string;

    /**
     * The script of the command a user types to open the worker again.
     */
    public function command(): string;
}
