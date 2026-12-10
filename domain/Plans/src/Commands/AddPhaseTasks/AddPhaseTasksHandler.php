<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTasks;

use App\Bus\Attributes\Atomic;
use App\Support\IdList;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Plans\Commands\MarkApprovalHistorical\MarkApprovalHistoricalCommand;
use Domain\Plans\Commands\RecordPhaseProgress\RecordPhaseProgressCommand;
use Domain\Plans\Commands\RecordPlanProgress\RecordPlanProgressCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Commands\Support\ResolvesTasks;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Exceptions\TaskAlreadyInAPhase;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;
use Domain\Tasks\Models\Task;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use PhpOption\Option;

/**
 * Adds the tasks to the phase at the revision the caller read, once Tasks confirmed in one read that every one exists
 * for the actor and is of the phase's project and none is in a phase yet; it counts their progress into the phase
 * and the plan and makes the phase's next revision.
 */
#[Atomic]
final readonly class AddPhaseTasksHandler extends PlanCommandHandler
{
    use ResolvesTasks;

    /**
     * @param  PhaseResolver<Phase>  $phase
     * @param  PhaseResolver<Collection<int, Phase>>  $holders
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('plan')]
        private PhaseResolver $phase,

        #[Many, Scoped(PhaseResolver::HOLDING_ANY_TASK, 'taskIds')]
        private PhaseResolver $holders,

        // ----------[ Dependencies ]----------

        private TaskProgressCounter $taskCounts,

    ) {}

    /**
     * @return Generator<int, RecordPhaseProgressCommand|RecordPlanProgressCommand|MarkApprovalHistoricalCommand, mixed, void>
     */
    public function handle(AddPhaseTasksCommand $command): Generator
    {
        $taskIds = $command->taskIds;

        $phase = $this->phase->resolve();

        $plan = $phase->plan;

        $plan->assertNotUnderReview();
        $phase->assertAtRevision($command->expectedRevision);

        $tasks = $this->tasksOf($taskIds);

        foreach ($tasks as $task) {
            $task->assertSameProjectAs($phase);
        }

        $this->assertTasksUnplaced($taskIds);

        $added = $this->insertTasks($phase, $tasks, $taskIds);
        $phaseProgress = $phase->progress->plus($added);
        $planProgress = $plan->progress->plus($added);

        yield new RecordPhaseProgressCommand($phase->id, $phaseProgress);
        yield new RecordPlanProgressCommand($plan->id, $planProgress);
        yield new MarkApprovalHistoricalCommand($plan->id);
    }

    /**
     * Places each task after the phase's last one and moves the phase on a revision; answers the progress the tasks add.
     *
     * @param  string|list<string>  ...$ids
     * @param  SupportCollection<string, Task>  $tasks
     */
    private function insertTasks(Phase $phase, SupportCollection $tasks, array|string ...$ids): PlanProgress
    {
        $flatIds = IdList::flatten($ids);

        $next = $phase->nextTaskPosition();

        foreach ($flatIds as $offset => $taskId) {
            $phase->createPhaseTask($taskId, $next + $offset);
        }

        $count = $this->taskCounts->progressOf($tasks->map->asResource());
        $phase->advanceRevision();

        return PlanProgress::ofTasks($count);
    }

    /**
     * @param  string|list<string>  ...$taskIds
     *
     * @throws TaskAlreadyInAPhase
     */
    private function assertTasksUnplaced(array|string ...$taskIds): void
    {
        $flatTaskIds = IdList::flatten($taskIds);

        $counts = array_count_values($flatTaskIds);
        $repeated = array_filter($counts, $this->isRepeated(...));
        $duplicates = array_keys($repeated);
        $holders = $this->holders->resolve();
        $placedIds = $holders->flatMap($this->taskIdsOf(...))->intersect($flatTaskIds);
        $placed = Option::fromValue($placedIds->first());

        if ($duplicates !== []) {
            throw TaskAlreadyInAPhase::forTask((string) $duplicates[0]);
        }

        if ($placed->isDefined()) {
            throw TaskAlreadyInAPhase::forTask($placed->get());
        }
    }

    private function isRepeated(int $count): bool
    {
        return $count > 1;
    }

    /**
     * @return list<string>
     */
    private function taskIdsOf(Phase $phase): array
    {
        return $phase->taskIds();
    }
}
