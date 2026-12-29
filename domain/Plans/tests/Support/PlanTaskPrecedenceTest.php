<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Support\PlanTaskPrecedence;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\NextTaskReader;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanTaskPrecedence::class)]
final class PlanTaskPrecedenceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use StartsPlans;

    public function test_a_low_task_of_a_started_plan_goes_before_a_high_one_and_after_a_critical_one(): void
    {
        $agent = $this->newAgent();
        $high = $this->taskOf($agent, 'Fix the socket', TaskPriority::Critical->value - 1);
        $planned = $this->taskOf($agent, 'Fix the footer', TaskPriority::Low->value);

        $this->startPlan($this->planOf($planned)->id);

        $this->assertSame($planned->id, $this->nextOf($agent));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($high->id)->status);
    }

    public function test_a_critical_task_in_no_plan_goes_before_the_plan(): void
    {
        $agent = $this->newAgent();
        $planned = $this->taskOf($agent, 'Fix the footer');
        $critical = $this->taskOf($agent, 'Fix the login', TaskPriority::Critical->value);

        $this->startPlan($this->planOf($planned)->id);

        $this->assertSame($critical->id, $this->nextOf($agent));
    }

    public function test_the_plan_is_walked_in_the_order_of_its_phases_whatever_the_priorities(): void
    {
        $agent = $this->newAgent();
        $later = $this->taskOf($agent, 'Write the docs', TaskPriority::Critical->value);
        $sooner = $this->taskOf($agent, 'Fix the socket', TaskPriority::Low->value);
        $plan = $this->planOf($sooner);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $this->phaseOf($plan)->id, $later->id));
        $this->startPlan($plan->id);

        $this->assertSame($sooner->id, $this->nextOf($agent));
    }

    public function test_the_tasks_of_a_plan_that_has_not_started_keep_their_priority(): void
    {
        $agent = $this->newAgent();
        $urgent = $this->taskOf($agent, 'Fix the login', TaskPriority::High->value);
        $approved = $this->taskOf($agent, 'Fix the footer', TaskPriority::Low->value);
        $draft = $this->taskOf($agent, 'Write the docs', TaskPriority::Low->value);

        $this->approvePlan($this->planOf($approved)->id);
        $this->planOf($draft);

        $this->assertSame($urgent->id, $this->nextOf($agent));
    }

    public function test_the_plan_in_focus_goes_before_another_started_plan(): void
    {
        $agent = $this->newAgent();
        $done = $this->taskOf($agent, 'Fix the socket');
        $focused = $this->taskOf($agent, 'Fix the footer', TaskPriority::Low->value);
        $other = $this->taskOf($agent, 'Fix the login', TaskPriority::High->value);

        $first = $this->planOf($done, $focused);
        $this->startPlan($first->id);
        $this->moveTo($done, TaskStatus::Started);
        $this->moveTo($done, TaskStatus::Completed);
        $this->startPlan($this->planOf($other)->id);

        $this->assertSame($focused->id, $this->nextOf($agent));
    }

    public function test_a_blocked_task_of_a_started_plan_is_passed_over(): void
    {
        $agent = $this->newAgent();
        $blocked = $this->taskOf($agent, 'Fix the socket', TaskPriority::High->value);
        $planned = $this->taskOf($agent, 'Fix the footer', TaskPriority::Low->value);

        $this->startPlan($this->planOf($blocked, $planned)->id);
        $this->dispatch(new BlockTaskCommand($blocked->id, BlockTaskData::new('Waits for the parts.')));

        $this->assertSame($planned->id, $this->nextOf($agent));
    }

    public function test_the_stop_notice_and_the_handed_out_task_name_the_plan(): void
    {
        Queue::fake([StartWithNotice::class]);

        $agent = $this->newAgent();
        $first = $this->taskOf($agent, 'Fix the socket');
        $planned = $this->taskOf($agent, 'Fix the footer');
        $plan = $this->planOf($planned);
        $source = __('plans.task_priority.decider', ['number' => $plan->number]);

        $this->startPlan($plan->id);

        $refusal = $this->hookOf($agent, 'Stop', ToolType::Other)->reason->getOrElse('');

        $this->moveTo($first, TaskStatus::Started);
        $this->moveTo($first, TaskStatus::Completed);

        $handedOut = $this->hookOf($agent, 'PostToolUse', ToolType::Journal)->context->getOrElse('');

        $this->assertStringContainsString($source, $refusal);
        $this->assertStringContainsString($planned->id, $handedOut);
        $this->assertStringContainsString($source, $handedOut);
    }

    public function test_an_agent_without_a_started_plan_reads_the_plans_once_for_each_question(): void
    {
        $agent = $this->newAgent();
        $task = $this->taskOf($agent, 'Fix the footer');

        $this->approvePlan($this->planOf($task)->id);

        $reader = $this->app->make(NextTaskReader::class);
        $queries = $this->queriesOn('plans', fn () => $reader->openTaskOf($agent->actorId()));

        // The priority that counts, the started plans, and the guard that holds back the tasks of unapproved plans.
        $this->assertCount(3, $queries);
    }

    /**
     * An agent of the current user.
     */
    private function newAgent(): Actor
    {
        $this->actor();

        return $this->agentActor();
    }

    /**
     * An open task of the agent.
     */
    private function taskOf(Actor $agent, string $title, int $priority = 20): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title, priority: $priority));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * A new draft plan with the tasks in one phase.
     */
    private function planOf(TaskResource ...$tasks): PlanResource
    {
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Release 6', brief: 'All of it.')));
        $phase = $this->phaseOf($plan);

        foreach ($tasks as $task) {
            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        }

        return $plan;
    }

    /**
     * A new phase at the end of the plan.
     */
    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    /**
     * The id of the task the journal starts for the agent.
     */
    private function nextOf(Actor $agent): string
    {
        return $this->dispatch(new StartNextTaskCommand($agent->actorId()))->get()->id;
    }

    /**
     * Has the user put the task in the status.
     */
    private function moveTo(TaskResource $task, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status)));
    }

    /**
     * What the agent is answered at the hook of its driver.
     */
    private function hookOf(Actor $agent, string $event, ToolType $toolType): object
    {
        return $this->dispatch(new ListenHookCommand($agent->actorId(), new HookCall($event, [], $toolType)));
    }
}
