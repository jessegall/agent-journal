<?php

declare(strict_types=1);

namespace Tests\Engine\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Overview\OverviewReader;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An agent reads first what it works on now, and only then what it remembers.
 *
 * @internal
 */
#[TestSubject(OverviewReader::class)]
final class OverviewOpeningTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsAssignments;
    use StartsPlans;

    public function test_it_opens_with_plain_language_the_project_the_task_in_focus_and_its_plan_before_the_memories(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $project = $this->readyProject('/projects/atlas');
        $projects = $this->createStub(WorkingProjectReader::class);

        $projects->method('projectOf')->willReturn(new Some($project->id));
        $this->app->instance(WorkingProjectReader::class, $projects);

        $this->asActor($agent, fn () => $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new('The gate squeaks.', 9)),
        ));

        $this->startTaskInPlanOf($agent);

        $texts = $this->app->make(OverviewReader::class)->textsFor($agent);

        $this->assertStringContainsString(__('agents.overview.plain_language'), $texts[0]);
        $this->assertStringContainsString($project->id, $texts[1]);
        $this->assertStringContainsString('title: Fix the gate', $texts[2]);
        $this->assertStringContainsString('title: Paint the house', $texts[3]);
        $this->assertStringContainsString('The gate squeaks.', end($texts));
    }

    public function test_an_agent_with_no_records_reads_only_how_to_write(): void
    {
        $this->actor();

        $overview = $this->app->make(OverviewReader::class);
        $texts = $overview->textsFor($this->agentActor());

        $this->assertCount(1, $texts);
        $this->assertStringContainsString(__('agents.overview.plain_language'), $texts[0]);
    }

    /**
     * Has the agent start a task of a plan it made.
     */
    private function startTaskInPlanOf(Actor $agent): void
    {
        $planData = CreatePlanData::new(title: 'Paint the house', brief: 'All of it.');
        $phaseData = CreatePhaseData::new(title: 'Garden', goal: 'It stands.');
        $taskData = CreateTaskData::new(title: 'Fix the gate', brief: 'Oil it.');

        $plan = $this->asActor($agent, fn () => $this->dispatch(new CreatePlanCommand($planData)));

        $task = $this->asActor($agent, function () use ($plan, $phaseData, $taskData): TaskResource {
            $phase = $this->dispatch(new CreatePhaseCommand($plan->id, $phaseData));
            $task = $this->dispatch(new CreateTaskCommand($taskData));

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

            return $task;
        });

        $this->approvePlan($plan->id);
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
    }
}
