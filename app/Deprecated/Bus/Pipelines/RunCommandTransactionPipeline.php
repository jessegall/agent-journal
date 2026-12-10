<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Contracts\RetriedConflict;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\Exceptions\CommandRetryExhausted;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Bus\Pipes\EnterTransaction;
use App\Deprecated\Bus\Pipes\JoinOpenTransaction;
use App\Deprecated\Bus\Pipes\RunCommand;
use App\Deprecated\Bus\Pipes\StartTransaction;
use App\Deprecated\Support\StackOperationDeadline;
use Illuminate\Database\DeadlockException;
use PDOException;
use Throwable;

/**
 * Runs one command in its transaction: it joins a transaction already open, or begins its own, attempted up to three
 * times on a serialization failure, deadlock or RetriedConflict; either way it runs marked as the running command and
 * finishes its unit before it ends.
 *
 * @implements PipelineDefinition<CommandTransactionRun, CommandOutcome>
 *
 * @deprecated
 */
final readonly class RunCommandTransactionPipeline implements PipelineDefinition
{
    private const int ATTEMPTS = 3;

    /**
     * A serialization failure, a deadlock, or a key another transaction took first, which the next attempt finds when
     * it asks whether the row is there.
     */
    private const array CONFLICT_CODES = [
        '40001',
        '40P01',
        '23505',
    ];

    public string $input = CommandTransactionRun::class;

    public string $output = CommandOutcome::class;

    public function __construct(private StackOperationDeadline $deadline) {}

    public function pipes(): array
    {
        $else = Step::attempted(
            StartTransaction::class,
            fn (CommandTransactionRun $run, int $attempt) => $run->forAttempt($attempt),
            $this->shouldRetry(...),
        );

        return [
            Step::conditional(
                fn (CommandTransactionRun $run) => $run->isJoining,
                then: JoinOpenTransaction::class,
                else: $else,
            ),
            EnterTransaction::class,
            RunCommand::class,
        ];
    }

    /**
     * Whether a failed attempt runs again: a conflict it may retry, with attempts and time left.
     *
     * @throws CommandRetryExhausted once a conflict is left with no attempt or time to retry it
     */
    private function shouldRetry(Throwable $failure, CommandTransactionRun $run): bool
    {
        if (! self::isConflict($failure)) {
            return false;
        }

        if ($this->hasNoMoreAttempts($run)) {
            throw CommandRetryExhausted::for($run->name(), $run->attempt, previous: $failure);
        }

        return true;
    }

    /**
     * Whether the failure, or a failure it was caused by, is a conflict the next attempt may not meet.
     */
    private static function isConflict(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if (self::isConflictFailure($cause)) {
                return true;
            }
        }

        return false;
    }

    private static function isConflictFailure(Throwable $cause): bool
    {
        return $cause instanceof RetriedConflict || $cause instanceof DeadlockException || self::isPdoConflict($cause);
    }

    private static function isPdoConflict(Throwable $cause): bool
    {
        return $cause instanceof PDOException && in_array((string) $cause->getCode(), self::CONFLICT_CODES, true);
    }

    private function hasNoMoreAttempts(CommandTransactionRun $run): bool
    {
        return $run->attempt === self::ATTEMPTS || $this->deadline->hasRunOut();
    }
}
