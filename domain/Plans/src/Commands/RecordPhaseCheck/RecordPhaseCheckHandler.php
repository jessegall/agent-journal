<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseCheck;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PhaseCheckRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskSummary;

/**
 * Accepts a check result for a phase only through Core's one result gate: a current receipt (never an evidence run,
 * a run without a result or a superseded receipt) published after the phase's tasks last changed.
 */
final readonly class RecordPhaseCheckHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks')]
        private PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,
        private TaskVisibility $tasks,

    ) {}

    /**
     * @throws PhaseCheckRefused
     */
    public function handle(RecordPhaseCheckCommand $command): PhaseCheck
    {
        $phase = $this->phase->resolve();

        $receipt = $this->availableReceipt($command->runId, $command->receiptId);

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
    private function availableReceipt(string $runId, string $receiptId): PublishedResult
    {
        $missingReceipt = PhaseCheckRefused::noReceipt($receiptId);
        $receipt = $this->receipts->find($runId, $receiptId)->getOrThrow($missingReceipt);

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
        $changes = array_map(fn (TaskSummary $task) => $task->changedAt, $this->tasks->summaries($phase->taskIds()));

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
