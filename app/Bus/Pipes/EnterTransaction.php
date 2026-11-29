<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\CurrentTransaction;
use App\Bus\EventUnitLifecycle;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Enters the command into the current transaction while the rest runs, so a command it runs joins it and a joined
 * failure is not passed over, and finishes its unit before it leaves: queued children join its isolation, and work
 * added while outer middleware unwound is drained with them.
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
        $this->currentTransaction->enter($run);

        try {
            $outcome = $next($run);
            $this->lifecycle->finishOpen($this->database);
            $this->currentTransaction->assertNoFailedJoinedCommand();

            return $outcome;
        } finally {
            $this->currentTransaction->leave();
        }
    }
}
