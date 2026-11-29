<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\OpenCommandTransaction;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use Closure;

/**
 * Marks the command as the one running in its transaction for the rest of the run, so a command it runs joins it and
 * a joined command's failure cannot be passed over.
 */
final readonly class MarkRunningCommand implements Pipe
{
    public function __construct(private OpenCommandTransaction $openTransaction) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        return $this->openTransaction->running($run->call, $run->isolation->value, fn (): CommandOutcome => $next($run));
    }
}
