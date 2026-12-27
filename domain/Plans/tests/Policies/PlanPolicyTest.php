<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Policies;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanPolicy::class)]
final class PlanPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;

    public function test_a_plan_with_its_phases_and_tasks_is_changed_by_its_owners_and_the_agents_below_them(): void
    {
        $this->assertPassedDown(
            UpdatePlanTool::class,
            fn (): array => Arr::only($this->plannedTask(), ['plan', 'title']),
        );
    }

    /**
     * @param  class-string<CommandTool>  $tool
     * @param  list<string>  $taken  the arguments the tool takes
     */
    #[TestWith([DeletePlanTool::class, ['plan']])]
    #[TestWith([CreatePhaseTool::class, ['plan', 'title', 'goal']])]
    #[TestWith([DeletePhaseTool::class, ['plan', 'phase']])]
    #[TestWith([RemovePlanTaskTool::class, ['plan', 'task']])]
    public function test_every_tool_on_a_plan_refuses_an_agent_that_did_not_write_it(string $tool, array $taken): void
    {
        $this->assertRefusesStrangers($tool, fn (): array => Arr::only($this->plannedTask(), $taken));
    }

    public function test_a_task_is_added_to_a_plan_by_the_agent_that_wrote_it(): void
    {
        $this->assertRefusesStrangers(AddPhaseTaskTool::class, fn (): array => [
            ...Arr::only($this->plannedTask(), ['plan', 'phase']),
            'task' => $this->newTaskId(),
        ]);
    }

    /**
     * A plan of who acts with one task in its phase, and words for a change of it.
     *
     * @return array<string, string>
     */
    private function plannedTask(): array
    {
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
        $phase = $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new('Build', 'It runs.')));
        $taskId = $this->newTaskId();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $taskId));

        return [
            'plan' => $plan->id,
            'phase' => $phase->id,
            'task' => $taskId,
            'title' => 'Ship it later',
            'goal' => 'It runs well.',
        ];
    }

    private function newTaskId(): string
    {
        $data = CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.');

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
