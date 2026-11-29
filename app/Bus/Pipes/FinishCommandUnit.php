<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\EventUnitLifecycle;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Runs the command, then finishes its attempt while it is still the running command: queued children join its
 * isolation, and work added while outer middleware unwound is drained with them.
 */
final readonly class FinishCommandUnit implements Pipe
{
    public function __construct(private ConnectionInterface $database, private EventUnitLifecycle $lifecycle) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $outcome = $next($run);
        $this->lifecycle->finishOpen($this->database);

        return $outcome;
    }
}
