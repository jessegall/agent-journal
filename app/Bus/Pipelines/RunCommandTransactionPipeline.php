<?php

declare(strict_types=1);

namespace App\Bus\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Dtos\CommandOutcome;
use App\Bus\Dtos\CommandTransactionRun;
use App\Bus\Effects\Exceptions\RolledBackConflict;
use App\Bus\Exceptions\CommandRetryExhausted;
use App\Bus\Pipelines\Support\Step;
use App\Bus\Pipes\EnterTransaction;
use App\Bus\Pipes\JoinOpenTransaction;
use App\Bus\Pipes\RunCommand;
use App\Bus\Pipes\StartTransaction;
use App\Support\StackOperationDeadline;
use Throwable;

/**
 * Runs one command in its transaction: it joins a transaction already open, or begins its own, attempted up to three
 * times on a serialization failure, deadlock or RetriedConflict; either way it runs marked as the running command and
 * finishes its unit before it ends.
 *
 * @implements PipelineDefinition<CommandTransactionRun, CommandOutcome>
 */
final readonly class RunCommandTransactionPipeline implements PipelineDefinition
{
    private const int ATTEMPTS = 3;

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
        if (! $this->isRolledBackConflict($failure)) {
            return false;
        }

        if ($this->hasNoMoreAttempts($run)) {
            throw CommandRetryExhausted::for($run->name(), $run->attempt, previous: $failure->failure);
        }

        return true;
    }

    /** @phpstan-assert-if-true RolledBackConflict $failure */
    private function isRolledBackConflict(Throwable $failure): bool
    {
        return $failure instanceof RolledBackConflict;
    }

    private function hasNoMoreAttempts(\App\Bus\Dtos\CommandTransactionRun $run): bool
    {
        return $run->attempt === self::ATTEMPTS || $this->deadline->hasRunOut();
    }
}
