<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Data\Contracts\StagedData;

/**
 * A handler whose command needs work outside the database, done before its transaction.
 *
 * @template TCommand of Command
 */
interface StagesData
{
    /**
     * What is staged for the command, which its handle() takes as a parameter of its class.
     *
     * @param  TCommand  $command
     * @return StagedData
     */
    public function stagedFor(Command $command): StagedData;
}
