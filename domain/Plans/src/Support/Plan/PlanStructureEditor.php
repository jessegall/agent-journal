<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use Domain\Plans\Exceptions\PhaseRevisionChanged;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Exceptions\TaskAlreadyInAPhase;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;
use PhpOption\Option;

/**
 * Places tasks in a phase once each and updates the task tallies under the plan and phase locks.
 */
final readonly class PlanStructureEditor
{
    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private TaskProgressCounter $taskCounts,

    ) {}

    /** @param list<string> $ids */
    private function attachTasks(Phase $phase, array $ids): void
    {
        $this->assertTasksUnassigned($ids);

        $next = $phase->nextTaskPosition();

        foreach ($ids as $offset => $taskId) {
            $phase->createPhaseTask($taskId, $next + $offset);
        }

        $this->recordAddedProgress($phase, $ids);
        $phase->plan->currentApproval?->markHistorical();
    }

    /**
     * Adds the tasks only when the phase is still at the revision the caller read; adding makes its new revision.
     *
     * @param  list<string>  $ids
     *
     * @throws PhaseRevisionChanged
     * @throws TaskAlreadyInAPhase
     * @throws PlanUnderReview
     */
    public function addTasksAtRevision(Phase $phase, int $expectedRevision, array $ids): void
    {
        $lockedPhase = $this->lockEditablePhase($phase);
        $lockedPhase->assertAtRevision($expectedRevision);
        $this->attachTasks($lockedPhase, $ids);
    }

    private function lockEditablePhase(Phase $phase): Phase
    {
        $plan = PlanResolver::one($phase->plan_id)->locked()->resolve();
        $plan->assertNotUnderReview();
        $lockedPhase = PhaseResolver::one($phase->id)->locked()->resolve();

        return $lockedPhase->setRelation('plan', $plan);
    }

    /** @param list<string> $ids */
    private function assertTasksUnassigned(array $ids): void
    {
        $counts = array_count_values($ids);
        $duplicates = array_filter($counts, fn (int $count) => $count > 1);
        $duplicateTaskIds = array_keys($duplicates);
        $holders = PhaseResolver::holdingAnyTask($ids)->many()->resolve();
        $placedIds = $holders->flatMap(static fn (Phase $phase) => $phase->taskIds())->intersect($ids);
        $alreadyPlacedTaskId = Option::fromValue($placedIds->first());

        if ($this->hasDuplicateTasks($duplicateTaskIds)) {
            throw TaskAlreadyInAPhase::forTask((string) $duplicateTaskIds[0]);
        }

        if ($alreadyPlacedTaskId->isDefined()) {
            throw TaskAlreadyInAPhase::forTask($alreadyPlacedTaskId->get());
        }
    }

    /** @param list<string> $ids */
    private function recordAddedProgress(Phase $phase, array $ids): void
    {
        $count = $this->taskCounts->progressOfPlaced($ids);
        $added = PlanProgressCount::of($count);
        $phaseProgress = $phase->progress->plus($added);
        $phase->recordProgress($phaseProgress);
        $phase->advanceRevision();
        $planProgress = $phase->plan->progress->plus($added);
        $phase->plan->recordProgress($planProgress);
    }

    /** @phpstan-assert-if-true !array{} $duplicateTaskIds */
    private function hasDuplicateTasks(mixed $duplicateTaskIds): bool
    {
        return $duplicateTaskIds !== [];
    }
}
