<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Resolvers;

use Domain\Plans\Http\Pages\Plans\Partials\TaskPlan;

use App\Actors\Contracts\CurrentActor;
use App\Declarations\SlotContext;
use App\Navigation\Contracts\SectionResolver;
use Domain\Plans\Data\TaskPlanData;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskVisibility;

/**
 * The plan and phase of the task open in Tasks' reader, read from Plans' own tables by the task's id. The task's
 * visibility is checked again through Tasks; every signed-in actor reads every plan, so a caller who may read the task
 * sees its plan.
 */
final readonly class TaskPlanSection implements SectionResolver
{
    public function __construct(
        private CurrentActor $actors,
        private TaskVisibility $tasks,
    ) {}

    public function read(SlotContext $context): TaskPlan
    {
        return TaskPlan::from(['key' => 'task-plan', 'props' => $this->content($context)]);
    }

    private function content(SlotContext $context): TaskPlanData
    {
        $this->actors->actor();
        $taskId = (string) $context->id;
        $this->tasks->requireVisible($taskId);
        $phase = Phase::query()->holdingTask($taskId)->withPlan()->first();

        if ($phase === null) {
            return TaskPlanData::from([]);
        }

        return TaskPlanData::ofPhase($phase);
    }
}
