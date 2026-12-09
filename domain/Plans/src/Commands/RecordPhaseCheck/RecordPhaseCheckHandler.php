<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseCheck;

use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Commands\Support\ResolvesTasks;
use Domain\Plans\Exceptions\PhaseCheckRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Models\Task;
use PhpOption\Option;

/**
 * Accepts a check result for a phase only through Core's one result gate: a current receipt (never an evidence run,
 * a run without a result or a superseded receipt) published after the phase's tasks last changed.
 */
final readonly class RecordPhaseCheckHandler extends PlanCommandHandler
{
    use ResolvesTasks;

    /**
     * @param  PhaseResolver<Phase>  $phase
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks')]
        private PhaseResolver $phase,

        #[Optional, Bind]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @throws PhaseCheckRefused
     */
    public function handle(RecordPhaseCheckCommand $command): PhaseCheck
    {
        $phase = $this->phase->resolve();

        $receipt = $this->availableReceipt($command->receiptId);

        $this->assertCurrentFor($phase, $receipt);

        $check = $phase->checkFromReceipt($receipt->receiptId);

        if ($check->isDefined()) {
            return $check->get();
        }

        return $phase->createPhaseCheck($receipt, $command->actor());
    }

    /**
     * @throws PhaseCheckRefused when there is no such receipt or its result is unavailable
     */
    private function availableReceipt(string $receiptId): PublishedResult
    {
        $missingReceipt = PhaseCheckRefused::noReceipt($receiptId);
        $current = $this->run->resolve()->flatMap(static fn (ProcessRun $run) => $run->currentResultOf($receiptId));
        $receipt = $current->getOrThrow($missingReceipt);

        if ($receipt->outcome === ResultOutcome::Unavailable) {
            throw PhaseCheckRefused::noReceipt($receipt->receiptId);
        }

        return $receipt;
    }

    /**
     * @throws PhaseCheckRefused when a task of the phase changed after the receipt was published
     */
    private function assertCurrentFor(Phase $phase, PublishedResult $receipt): void
    {
        $tasks = $this->tasksOf($phase->taskIds());
        $changes = $tasks->map(static fn (Task $task) => $task->summary->changedAt)->values()->all();

        if ($this->predatesLatestChange($changes, $receipt)) {
            throw PhaseCheckRefused::stale($receipt->receiptId, $receipt->runId);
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
