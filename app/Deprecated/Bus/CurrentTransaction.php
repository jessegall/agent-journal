<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\Exceptions\ExplicitTransactionInCommand;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Throwable;
use App\Deprecated\Bus\CommandCall;

/**
 * The transaction this request is in, if any: the run of the command that entered it, and which command joined to it
 * failed, if one did. Scoped, so a worker serving the next request starts with none.
 *
 * @deprecated
 */
#[Scoped]
final class CurrentTransaction
{
    /**
     * The run of the command that holds the transaction, none while no command does.
     */
    private CommandTransactionRun|null $run = null;

    /**
     * The refusal a joined command's failure left, naming it and the command it ran inside.
     */
    private EventUnitRefused|null $ignoredFailure = null;

    /**
     * Runs the work with the command's run as the current transaction, with no joined failure yet, and leaves it
     * however the work ends: a failure belongs to that run alone, so a transaction opened after it is clean.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(CommandTransactionRun $run, Closure $work): mixed
    {
        $this->run = $run;
        $this->ignoredFailure = null;

        try {
            return $work();
        } finally {
            $this->run = null;
            $this->ignoredFailure = null;
        }
    }

    /**
     * Runs a joined command's steps and remembers its failure, so the outer command cannot carry on past it.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function joined(CommandCall $call, Closure $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $failure) {
            $this->ignoredFailure ??= EventUnitRefused::ignoredFailure((string) $this->commandName(), $call->name());

            throw $failure;
        }
    }

    public function isActive(): bool
    {
        return $this->run !== null;
    }

    public function commandName(): string|null
    {
        return $this->run?->name();
    }

    public function isolation(): string|null
    {
        return $this->run?->isolation->value;
    }

    public function hasFailedJoinedCommand(): bool
    {
        return $this->ignoredFailure !== null;
    }

    /**
     * Refuses to go on once a command joined to this one failed and its caller went on: half of it would commit.
     *
     * @throws EventUnitRefused
     */
    public function assertNoFailedJoinedCommand(): void
    {
        if ($this->ignoredFailure !== null) {
            throw $this->ignoredFailure;
        }
    }

    /**
     * Called before any transaction begins: while a command runs, the bus owns the transaction and none other opens.
     */
    public function assertNoExplicitTransaction(): void
    {
        if ($this->run !== null) {
            throw ExplicitTransactionInCommand::for($this->run->name());
        }
    }
}
