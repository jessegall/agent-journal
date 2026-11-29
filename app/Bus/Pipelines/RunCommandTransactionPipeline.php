<?php

declare(strict_types=1);

namespace App\Bus\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Contracts\RetriedConflict;
use App\Bus\Exceptions\CommandRetryExhausted;
use App\Bus\Pipes\BeginAttempt;
use App\Bus\Pipes\FinishCommandUnit;
use App\Bus\Pipes\JoinOpenTransaction;
use App\Bus\Pipes\MarkRunningCommand;
use App\Bus\Pipes\RunCommand;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use App\Pipelines\Support\Step;
use App\Support\StackOperationDeadline;
use Illuminate\Database\QueryException;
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

    private const array RETRIED_CODES = [
        '40001',
        '40P01',
    ];

    public string $input = CommandTransactionRun::class;

    public string $output = CommandOutcome::class;

    public function __construct(private StackOperationDeadline $deadline) {}

    public function pipes(): array
    {
        return [
            Step::conditional(
                fn (CommandTransactionRun $run) => $run->isJoining,
                then: JoinOpenTransaction::class,
                else: Step::attempted(
                    BeginAttempt::class,
                    run: fn (CommandTransactionRun $run, int $attempt) => $run->forAttempt($attempt),
                    retry: $this->shouldRetry(...),
                ),
            ),
            MarkRunningCommand::class,
            FinishCommandUnit::class,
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
        $isConflict = $failure instanceof RetriedConflict
            || ($failure instanceof QueryException && in_array($failure->getCode(), self::RETRIED_CODES, true));

        if (! $isConflict) {
            return false;
        }

        if ($run->attempt === self::ATTEMPTS || $this->deadline->hasRunOut()) {
            throw CommandRetryExhausted::for($run->name(), $run->attempt, previous: $failure);
        }

        return true;
    }
}
