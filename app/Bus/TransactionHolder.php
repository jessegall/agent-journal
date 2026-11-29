<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\Exceptions\ExplicitTransactionInCommand;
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
    private string|null $command = null;

    private string|null $isolation = null;

    /**
     * The refusal a joined command's failure left, naming it and the command it ran inside.
     */
    private EventUnitRefused|null $ignoredFailure = null;

    /**
     * Marks the command as the one holding the open transaction, with no joined failure yet.
     */
    public function hold(CommandCall $call, string $isolation): void
    {
        $this->command = $call->name();
        $this->isolation = $isolation;
        $this->ignoredFailure = null;
    }

    /**
     * Clears the mark however the run ended: a failure belongs to that run alone, so a transaction opened after it,
     * such as one keeping a refusal, is clean.
     */
    public function release(): void
    {
        $this->command = null;
        $this->isolation = null;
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
            $this->ignoredFailure ??= EventUnitRefused::ignoredFailure((string) $this->command, $call->name());

            throw $failure;
        }
    }

    public function isHeld(): bool
    {
        return $this->command !== null;
    }

    public function holderName(): string|null
    {
        return $this->command;
    }

    public function isolation(): string|null
    {
        return $this->isolation;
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
        if ($this->command !== null) {
            throw ExplicitTransactionInCommand::for($this->command);
        }
    }
}
