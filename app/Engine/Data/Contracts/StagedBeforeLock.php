<?php

declare(strict_types=1);

namespace App\Engine\Data\Contracts;

/**
 * Data whose slow part, such as writing a file, is done before its command takes its locks.
 */
interface StagedBeforeLock
{
    /**
     * Does the slow part now, before the command reads and locks its records.
     */
    public function stage(): void;

    /**
     * Removes what staging left and the command did not take, such as a staged file it never moved.
     */
    public function dropStaged(): void;
}
