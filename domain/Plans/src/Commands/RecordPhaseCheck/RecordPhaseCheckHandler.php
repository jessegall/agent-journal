<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseCheck;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PhaseCheckRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\PhaseCheckResolver;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskSummary;

// ----------[ Resolver Scopes ]----------

#[Scoped(Phase::class, [
    new IdScope(new EntryValue('command.phaseId')),
])]

// ----------[ Class ]----------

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

        #[ResolvesAs(ModelResolver::ONE)]
        private PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,
        private TaskVisibility $tasks,
        #[Resolver]
        private PhaseTaskResolver $phaseTaskResolver,
        #[Resolver]
        private PhaseCheckResolver $phaseCheckResolver,

    ) {}

    /**
     * @throws PhaseCheckRefused
     */
    public function handle(RecordPhaseCheckCommand $command): string
    {
        $phase = $this->phase->resolve();
        $receipt = $this->availableReceipt($command->receiptId);
        $this->assertCurrentFor($phase, $receipt);

        PhaseCheck::create($phase, $receipt, $command->dispatchedBy());

        return $this->phaseCheckResolver->forReceipt($phase, $receipt->receiptId)->one()->resolve()->getKey();
    }

    /**
     * @throws PhaseCheckRefused when there is no such receipt or its result is unavailable
     */
    private function availableReceipt(string $receiptId): PublishedResult
    {
        $missingReceipt = PhaseCheckRefused::noReceipt($receiptId);
        $receipt = $this->receipts->find($receiptId)->getOrThrow($missingReceipt);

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
        $taskIds = $this->phaseTaskResolver->taskIdsForPhase($phase->id)->resolve();
        $changes = array_map(fn (TaskSummary $task) => $task->changedAt, $this->tasks->summaries($taskIds));

        if ($changes !== [] && $receipt->publishedAt->lessThan(max($changes))) {
            throw PhaseCheckRefused::stale($receipt->receiptId, $receipt->runId);
        }
    }
}
