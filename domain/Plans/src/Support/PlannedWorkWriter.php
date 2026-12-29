<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;

/**
 * Writes phases and tasks into a plan, as the agent the plan belongs to.
 */
final readonly class PlannedWorkWriter
{
    public function __construct(private CurrentActor $current, private CommandBus $commands, private TasksApi $tasks) {}

    /**
     * Adds each phase at the plan's end, with its tasks.
     *
     * @param  Plan  $plan
     * @param  string  $projectId
     * @param  list<PlannedPhase>  $phases
     */
    public function addPhases(Plan $plan, string $projectId, array $phases): void
    {
        foreach ($phases as $planned) {
            $data = CreatePhaseData::new($planned->title, $planned->goal);
            $phase = $this->commands->dispatch(new CreatePhaseCommand($plan->id, $data));

            $this->addTasks($plan, $phase->id, $projectId, $planned->tasks);
        }
    }

    /**
     * Creates each task for the plan's agent and adds it at the phase's end.
     *
     * @param  Plan  $plan
     * @param  string  $phaseId
     * @param  string  $projectId
     * @param  list<PlannedTask>  $tasks
     */
    public function addTasks(Plan $plan, string $phaseId, string $projectId, array $tasks): void
    {
        foreach ($tasks as $planned) {
            $this->current->actingAs($plan->actor_id, fn (): mixed => $this->addTask($plan, $phaseId, $projectId, $planned));
        }
    }

    /**
     * @param  Plan  $plan
     * @param  string  $phaseId
     * @param  string  $projectId
     * @param  PlannedTask  $planned
     * @return mixed
     */
    private function addTask(Plan $plan, string $phaseId, string $projectId, PlannedTask $planned): mixed
    {
        $task = $this->tasks->create($planned->title, $planned->brief, $plan->actor_id, $projectId);

        return $this->commands->dispatch(new AddPhaseTaskCommand($plan->id, $phaseId, $task->id));
    }
}
