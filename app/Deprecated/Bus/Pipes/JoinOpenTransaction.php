<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Contracts\OuterTransactionOwner;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\CurrentTransaction;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\Enums\TransactionIsolation;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Bus\Exceptions\CommandTransactionMismatch;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * A command that comes while a transaction is open joins it, with no savepoint, once its isolation and limits fit: a
 * command inside a running one runs joined to it, the first inside a stack transaction becomes the running command, and
 * the first inside a registered outer owner's transaction owns its unit.
 *
 * @deprecated
 */
final readonly class JoinOpenTransaction implements Pipe
{
    public function __construct(
        private ConnectionInterface $database,
        private CurrentTransaction $currentTransaction,
        private EventUnitLifecycle $lifecycle,
        private ActiveEventUnitRegistry $units,
        private OuterTransactionOwner $outerOwner,
        private Transaction $transaction,
    ) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $joined = $run->inIsolation($this->joinableIsolation($run));

        if (! $this->currentTransaction->isActive()) {
            if (! $this->isEnlisted()) {
                throw CommandTransactionMismatch::notEnlisted($run->name());
            }

            if ($this->isUnownedOuterTransaction()) {
                return $this->lifecycle->runInOpen($this->database, $run->name(), fn () => $next($joined));
            }
        }

        return $this->lifecycle->within($this->database, fn () => $this->runJoiningTransaction($run, $next, $joined));
    }

    /**
     * A command needs its isolation and limits. A child without a snapshot requirement can use its parent's snapshot.
     */
    private function joinableIsolation(CommandTransactionRun $run): TransactionIsolation
    {
        $open = $this->currentTransaction->isolation() ?? $this->transaction->isolation();

        if ($this->needsNoTransaction()) {
            throw CommandTransactionMismatch::for(
                $run->name(),
                'the open transaction has no lock and statement limits; open it through the bus or the stack transaction',
            );
        }

        if ($this->hasIncompatibleIsolation($run, $open)) {
            return TransactionIsolation::RepeatableRead;
        }

        if ($this->needsDifferentIsolation($open, $run)) {
            $outer = $this->currentTransaction->commandName() ?? 'code outside the bus';

            throw CommandTransactionMismatch::for(
                $run->name(),
                "it needs {$run->isolation->value} and the transaction {$outer} opened is {$open}",
            );
        }

        return $run->isolation;
    }

    /**
     * Whether an owner enlisted the open transaction: a unit is open on it, or the registered outer owner will open one.
     */
    private function isEnlisted(): bool
    {
        return $this->units->activeFor($this->database)->isDefined() || $this->outerOwner->isRegistered();
    }

    /**
     * Whether the open transaction is the registered outer owner's with no unit yet, so this command owns one.
     */
    private function isUnownedOuterTransaction(): bool
    {
        return $this->outerOwner->isRegistered() && $this->units->activeFor($this->database)->isEmpty();
    }

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    private function runJoiningTransaction(CommandTransactionRun $run, Closure $next, CommandTransactionRun $joined): CommandOutcome
    {
        if ($this->currentTransaction->isActive()) {
            $reply = $this->currentTransaction->joined($run->call, fn () => $run->runCommand()->reply);

            return new CommandOutcome($reply);
        }

        return $next($joined);
    }

    private function needsDifferentIsolation(string $open, CommandTransactionRun $run): bool
    {
        return $open !== $run->isolation->value;
    }

    private function needsNoTransaction(): bool
    {
        return ! $this->currentTransaction->isActive() && ! $this->transaction->hasLimits();
    }

    private function hasIncompatibleIsolation(CommandTransactionRun $run, string $open): bool
    {
        return $this->currentTransaction->isActive()
            && $run->isolation === TransactionIsolation::ReadCommitted
            && $open === TransactionIsolation::RepeatableRead->value;
    }
}
