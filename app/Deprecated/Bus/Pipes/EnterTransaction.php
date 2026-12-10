<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\CurrentTransaction;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\EventUnitLifecycle;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Enters the command into the current transaction while the rest runs, so a command it runs joins it and a joined
 * failure is not passed over, and finishes its unit before it leaves: queued children join its isolation, and work
 * added while outer middleware unwound has its listeners run with them.
 *
 * @deprecated
 */
final readonly class EnterTransaction implements Pipe
{
    public function __construct(
        private CurrentTransaction $currentTransaction,
        private ConnectionInterface $database,
        private EventUnitLifecycle $lifecycle,
    ) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        return $this->currentTransaction->within($run, fn (): CommandOutcome => $this->runToQuiet($run, $next));
    }

    /**
     * Runs the command, then finishes its open unit and checks that no joined command failed.
     */
    private function runToQuiet(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $outcome = $next($run);
        $this->lifecycle->finishOpen($this->database);
        $this->currentTransaction->assertNoFailedJoinedCommand();

        return $outcome;
    }
}
