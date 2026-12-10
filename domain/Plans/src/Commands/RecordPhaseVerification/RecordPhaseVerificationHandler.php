<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseVerification;

use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Commands\Support\ResolvesTasks;
use Domain\Plans\Exceptions\PhaseVerificationRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseVerification;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Models\Task;
use PhpOption\Option;

/**
 * Accepts a check result for a phase only through Core's one result gate: a current receipt (never an evidence run,
 * a run without a result or a superseded receipt) published after the phase's tasks last changed.
 *
 * @deprecated
 */
final readonly class RecordPhaseVerificationHandler extends PlanCommandHandler
{
    use ResolvesTasks;

    /**
     * @param  PhaseResolver<Phase>  $phase
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('phaseTasks')]
        private PhaseResolver $phase,

        #[Optional]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @throws PhaseVerificationRefused
     */
    public function handle(RecordPhaseVerificationCommand $command): PhaseVerification
    {
        $phase = $this->phase->byId($command->phaseId)->resolve();

        $receipt = $this->availableReceipt($command->receiptId, $command->runId);

        $this->assertCurrentFor($phase, $receipt);

        $verification = $phase->verificationFromReceipt($receipt->receiptId);

        if ($verification->isDefined()) {
            return $verification->get();
        }

        return $phase->createPhaseVerification($receipt, $command->actor());
    }

    /**
     * @throws PhaseVerificationRefused when there is no such receipt or its result is unavailable
     */
    private function availableReceipt(string $receiptId, string $runId): PublishedResult
    {
        $missingReceipt = PhaseVerificationRefused::noReceipt($receiptId);
        $current = $this->run->byId($runId)->resolve()->flatMap(static fn (ProcessRun $run) => $run->currentResultOf($receiptId));
        $receipt = $current->getOrThrow($missingReceipt);

        if ($receipt->outcome === ResultOutcome::Unavailable) {
            throw PhaseVerificationRefused::noReceipt($receipt->receiptId);
        }

        return $receipt;
    }

    /**
     * @throws PhaseVerificationRefused when a task of the phase changed after the receipt was published
     */
    private function assertCurrentFor(Phase $phase, PublishedResult $receipt): void
    {
        $tasks = $this->tasksOf($phase->taskIds());
        $changes = $tasks->map(static fn (Task $task) => $task->summary->changedAt)->values()->all();

        if ($this->predatesLatestChange($changes, $receipt)) {
            throw PhaseVerificationRefused::stale($receipt->receiptId, $receipt->runId);
        }
    }

    /**
     * @param  array<array-key, mixed>  $changes
     *
     * @phpstan-assert-if-true !=array{} $changes
     */
    private function predatesLatestChange(array $changes, PublishedResult $receipt): bool
    {
        return $changes !== [] && $receipt->publishedAt->lessThan(max($changes));
    }
}
