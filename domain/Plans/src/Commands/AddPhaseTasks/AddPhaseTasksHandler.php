<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTasks;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\TaskAlreadyInAPhase;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Support\Plan\PlanProgressCount;
use Domain\Tasks\Contracts\TaskProgressCounter;
use Domain\Tasks\Contracts\TaskVisibility;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Phase::class, new PredicateScope('holdingAnyTask', new Bind('taskIds')))]

/**
 * Adds the tasks to the phase at the revision the caller read, once Tasks confirmed in one read that every one exists
 * for the actor and is of the phase's project and none is in a phase yet; it counts their progress into the phase
 * and the plan and makes the phase's next revision.
 */
final readonly class AddPhaseTasksHandler extends PlanCommandHandler
{
    /**
     * @param  PhaseResolver<Phase>  $phase
     * @param  PhaseResolver<Collection<int, Phase>>  $holders
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('plan'), Scoped]
        private PhaseResolver $phase,

        #[Many]
        private PhaseResolver $holders,

        // ----------[ Dependencies ]----------

        private TaskVisibility $tasks,
        private TaskProgressCounter $taskCounts,

    ) {}

    public function handle(AddPhaseTasksCommand $command): void
    {
        $phase = $this->phase->resolve();

        $taskIds = $command->taskIds;

        $phase->plan->assertNotUnderReview();
        $phase->assertAtRevision($command->expectedRevision);
        $this->tasks->requireAllVisibleBeside($taskIds, $phase);
        $this->assertTasksUnplaced($taskIds);
        $this->insertTasks($phase, $taskIds);
        $phase->plan->currentApproval?->markHistorical();
    }

    /**
     * Places each task after the phase's last one and counts their progress into the phase and its plan.
     *
     * @param  list<string>  $ids
     */
    private function insertTasks(Phase $phase, array $ids): void
    {
        $next = $phase->nextTaskPosition();

        foreach ($ids as $offset => $taskId) {
            $phase->createPhaseTask($taskId, $next + $offset);
        }

        $count = $this->taskCounts->progressOfPlaced($ids);
        $added = PlanProgressCount::of($count);
        $phaseProgress = $phase->progress->plus($added);
        $phase->recordProgress($phaseProgress);
        $phase->advanceRevision();
        $planProgress = $phase->plan->progress->plus($added);
        $phase->plan->recordProgress($planProgress);
    }

    /**
     * @param  list<string>  $taskIds
     *
     * @throws TaskAlreadyInAPhase
     */
    private function assertTasksUnplaced(array $taskIds): void
    {
        $counts = array_count_values($taskIds);
        $repeated = array_filter($counts, self::isRepeated(...));
        $duplicates = array_keys($repeated);
        $holders = $this->holders->resolve();
        $placedIds = $holders->flatMap(self::taskIdsOf(...))->intersect($taskIds);
        $placed = Option::fromValue($placedIds->first());

        $hasDuplicates = $duplicates !== [];

        if ($hasDuplicates) {
            throw TaskAlreadyInAPhase::forTask((string) $duplicates[0]);
        }

        if ($placed->isDefined()) {
            throw TaskAlreadyInAPhase::forTask($placed->get());
        }
    }

    private static function isRepeated(int $count): bool
    {
        return $count > 1;
    }

    /**
     * @return list<string>
     */
    private static function taskIdsOf(Phase $phase): array
    {
        return $phase->taskIds();
    }
}
