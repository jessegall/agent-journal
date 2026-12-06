<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Exceptions\PhaseRevisionChanged;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Exceptions\TaskAlreadyInAPhase;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;

/**
 * Changes a plan's structure under the plan's lock: a new phase, and tasks placed in a phase once each, which moves
 * the phase's and the plan's task tallies by the placed tasks alone.
 */
final readonly class PlanStructureEditor
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskProgressCounter $taskCounts,
        private PlanReviewCheck $approvals,

    ) {}

    public function addPhase(Plan $plan, string $title): Phase
    {
        $this->plan->editableWithId($plan->id)->resolve();
        $this->approvals->retireCurrentOf($plan);

        return Phase::create($plan, $title);
    }

    /**
     * Places the tasks at the end of the phase, in the given order, as a new revision of the phase, so a reader paging
     * the phase at the old one starts it over; a task already in a phase, or named twice, is refused before anything is
     * written. It runs inside the caller's transaction.
     *
     * @param  list<string>  $ids
     *
     * @throws TaskAlreadyInAPhase
     * @throws PlanUnderReview
     */
    public function addTasks(Phase $phase, array $ids): void
    {
        $plan = $this->plan->editableWithId($phase->plan_id)->resolve();
        $phase->refresh();
        $this->assertTasksUnassigned($ids);

        $next = $this->task->countInPhase($phase->id)->resolve() + 1;

        foreach ($ids as $offset => $taskId) {
            PhaseTask::create($phase, $taskId, $next + $offset);
        }

        $this->recordAddedProgress($plan, $phase, $ids);
        $this->approvals->retireCurrentOf($plan);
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
        $this->plan->editableWithId($phase->plan_id)->resolve();
        $phase->refresh();
        $phase->assertAtRevision($expectedRevision);
        $this->addTasks($phase, $ids);
    }

    /** @param list<string> $ids */
    private function assertTasksUnassigned(array $ids): void
    {
        $counts = array_count_values($ids);
        $duplicates = array_filter($counts, fn (int $count) => $count > 1);
        $duplicateTaskIds = array_keys($duplicates);
        $placed = $this->task->forTasks($ids)->optional()->resolve();
        $alreadyPlacedTaskId = $placed->map(static fn (PhaseTask $phaseTask) => $phaseTask->task_id);

        if ($duplicateTaskIds !== []) {
            throw TaskAlreadyInAPhase::forTask((string) $duplicateTaskIds[0]);
        }

        if ($alreadyPlacedTaskId->isDefined()) {
            throw TaskAlreadyInAPhase::forTask($alreadyPlacedTaskId->get());
        }
    }

    /** @param list<string> $ids */
    private function recordAddedProgress(Plan $plan, Phase $phase, array $ids): void
    {
        $count = $this->taskCounts->progressOfPlaced($ids);
        $added = PlanProgressCount::of($count);
        $phaseProgress = $phase->progress->plus($added);
        $phase->recordProgress($phaseProgress);
        $phase->advanceRevision();
        $planProgress = $plan->progress->plus($added);
        $plan->recordProgress($planProgress);
    }
}
