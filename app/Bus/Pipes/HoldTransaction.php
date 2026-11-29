<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\EventUnitLifecycle;
use App\Bus\TransactionHolder;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Holds the transaction for the command while the rest runs, so a command it runs joins it and a joined failure is
 * not passed over, and finishes its attempt while it still holds it: queued children join its isolation, and work added
 * while outer middleware unwound is drained with them.
 */
final readonly class HoldTransaction implements Pipe
{
    public function __construct(
        private TransactionHolder $holder,
        private ConnectionInterface $database,
        private EventUnitLifecycle $lifecycle,
    ) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $this->holder->hold($run->call, $run->isolation->value);

        try {
            $outcome = $next($run);
            $this->lifecycle->finishOpen($this->database);
            $this->holder->assertNoFailedJoinedCommand();

            return $outcome;
        } finally {
            $this->holder->release();
        }
    }
}
