<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\Exceptions\ExplicitTransactionInCommand;
use App\Bus\Values\CommandTransactionRun;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Throwable;

/**
 * Which command holds the transaction of this request, in what isolation, and which command joined to it failed, if
 * one did. Scoped, so a worker serving the next request starts with none.
 */
#[Scoped]
final class TransactionHolder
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
     * Marks the command as the one holding the open transaction, with no joined failure yet.
     */
    public function hold(CommandTransactionRun $run): void
    {
        $this->run = $run;
        $this->ignoredFailure = null;
    }

    /**
     * Clears the mark however the run ended: a failure belongs to that run alone, so a transaction opened after it,
     * such as one keeping a refusal, is clean.
     */
    public function release(): void
    {
        $this->run = null;
        $this->ignoredFailure = null;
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
            $this->ignoredFailure ??= EventUnitRefused::ignoredFailure((string) $this->holderName(), $call->name());

            throw $failure;
        }
    }

    public function isHeld(): bool
    {
        return $this->run !== null;
    }

    public function holderName(): string|null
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
