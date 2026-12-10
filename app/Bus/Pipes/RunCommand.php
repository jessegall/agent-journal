<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\Dtos\CommandOutcome;
use App\Bus\Dtos\CommandTransactionRun;

/**
 * Runs the command itself, at the end of its transaction's steps.
 *
 * @deprecated
 */
final readonly class RunCommand implements Pipe
{
    public function handle(CommandTransactionRun $run): CommandOutcome
    {
        return $run->runCommand();
    }
}
