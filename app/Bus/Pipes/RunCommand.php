<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;

/**
 * Runs the command itself, at the end of its transaction's steps.
 */
final readonly class RunCommand implements Pipe
{
    public function handle(CommandTransactionRun $run): CommandOutcome
    {
        return $run->runCommand();
    }
}
