<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;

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
