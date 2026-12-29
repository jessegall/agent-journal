<?php

declare(strict_types=1);

namespace App\Engine\Data\Contracts;

/**
 * Data whose work outside the database, such as writing a file, is done once, before its command's transaction.
 */
interface StagedData
{
    /**
     * Does the work now; what an earlier call did stands.
     */
    public function stage(): void;

    /**
     * Removes what staging left and no saved change took; called once the transaction ended.
     */
    public function dropStaged(): void;
}
