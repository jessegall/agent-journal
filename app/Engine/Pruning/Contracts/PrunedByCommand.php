<?php

declare(strict_types=1);

namespace App\Engine\Pruning\Contracts;

use App\Engine\Bus\Command;

/**
 * A prunable model that other records name, so a command of its own deletes its records and tells which went.
 */
interface PrunedByCommand
{
    /**
     * The command that deletes those of the records that are still prunable.
     *
     * @param  list<string>  $ids
     * @return Command<mixed>
     */
    public function pruneCommand(array $ids): Command;
}
