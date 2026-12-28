<?php

declare(strict_types=1);

namespace App\Engine\Data\Contracts;

/**
 * Data whose slow part, such as writing a file, is done once, before its command runs.
 */
interface StagedData
{
    /**
     * Does the slow part now, before the command reads its records.
     */
    public function stage(): void;

    /**
     * Removes what staging left and the command did not take, such as a staged file it never moved.
     */
    public function dropStaged(): void;
}
