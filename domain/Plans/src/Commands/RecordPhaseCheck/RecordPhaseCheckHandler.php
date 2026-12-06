<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseCheck;

use App\Bus\Contracts\ResultReceipts;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PhaseCheckRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\PhaseCheckResolver;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskSummary;

/**
 * Accepts a check result for a phase only through Core's one result gate: a current receipt (never an evidence run,
 * a run without a result or a superseded receipt) published after the phase's tasks last changed.
 */
final readonly class RecordPhaseCheckHandler extends PlanCommandHandler
{
    public function __construct(
        private ResultReceipts $receipts,
        private TaskVisibility $tasks,
        #[Resolver]
        private PhaseResolver $phaseResolver,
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
        $phase = $this->phaseResolver->oneById($command->phaseId)->resolve();
        $missingReceipt = PhaseCheckRefused::noReceipt($command->receiptId);
        $receipt = $this->receipts->find($command->receiptId)->getOrThrow($missingReceipt);

        if ($receipt->outcome === ResultOutcome::Unavailable) {
            throw PhaseCheckRefused::noReceipt($receipt->receiptId);
        }

        $taskIds = $this->phaseTaskResolver->taskIdsOfPhase($phase->id)->resolve();
        $changes = array_map(fn (TaskSummary $task) => $task->changedAt, $this->tasks->summaries($taskIds));

        if ($changes !== [] && $receipt->publishedAt->lessThan(max($changes))) {
            throw PhaseCheckRefused::stale($receipt->receiptId, $receipt->runId);
        }

        PhaseCheck::create($phase, $receipt, $command->dispatchedBy());

        return $this->phaseCheckResolver->ofReceipt($phase, $receipt->receiptId)->one()->resolve()->getKey();
    }
}
