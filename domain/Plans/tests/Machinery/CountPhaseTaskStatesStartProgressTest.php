<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery;

use App\Agents\Models\AgentSession;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Listeners\CountPhaseTaskState;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Events\Dispatcher;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Settings\SwitchesDomainsOff;

/**
 * A task's start notifies the plan that holds it, after the commit: a task in no phase notifies no plan, and with Plans
 * switched off the start still works and notifies none.
 */
#[TestsMachinery(CountPhaseTaskState::class)]
final class CountPhaseTaskStatesStartProgressTest extends TestCase
{
    use CommitsHookRecords;
    use SwitchesDomainsOff;

    private const array TABLES = [
        'tasks',
        'task_runs',
        'assignments',
        'agent_stacks',
        'shell_receipts',
        'users',
        'agents',
        'agent_sessions',
        'number_groups',
        'inboxes',
        'inbox_members',
        'task_history',
        'plans',
        'phases',
        'phase_tasks',
        'session_tokens',
        'hook_calls',
        'links',
        'settings_records',
    ];

    private AgentSession $session;

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class, TasksDomain::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = $this->journal->owner()->idleAgent('Worker')
            ->startSession('Worker', 'Worker')
            ->sessionCalled('Worker');
    }

    public function test_the_plan_holding_the_task_at_its_start_is_the_one_notified_after_the_commit(): void
    {
        $plan = Plan::factory()->create();
        $task = $this->tasks()->createTask('task');
        $phase = Phase::create($plan, 'Work');
        $this->planStructure()->addTasksAtRevision($phase, $phase->revision, [$task->id]);
        $progress = $this->received();

        $this->start($task);

        $this->assertSame([$plan->id], array_map(fn (PlanProgressChanged $changed) => $changed->planId, $progress()));
    }

    public function test_a_task_in_no_phase_notifies_no_plan(): void
    {
        $progress = $this->received();

        $this->start($this->tasks()->createTask('Loose'));

        $this->assertSame([], $progress());
    }

    public function test_with_plans_switched_off_the_start_works_and_notifies_no_plan(): void
    {
        $plan = Plan::factory()->create();
        $task = $this->tasks()->createTask('task');
        $phase = Phase::create($plan, 'Work');
        $this->planStructure()->addTasksAtRevision($phase, $phase->revision, [$task->id]);
        $this->switchDomainOff('plans');
        $progress = $this->received();

        $this->start($task);

        $this->assertSame(TaskStatus::Started, $task->refresh()->status);
        $this->assertSame([], $progress());
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    private function planStructure(): PlanStructureEditor
    {
        return $this->app->make(PlanStructureEditor::class);
    }

    private function start(Task $task): void
    {
        $this->journal->actAsAgentIds(
            $this->session->agent_id,
            $this->session->id,
        )->run(new StartTaskCommand($task->id));
    }

    /**
     * Each plan progress change the dispatcher delivers from now on.
     *
     * @return callable(): list<PlanProgressChanged>
     */
    private function received(): callable
    {
        $received = [];

        $this->app->make(Dispatcher::class)->listen(
            PlanProgressChanged::class,
            function (PlanProgressChanged $changed) use (&$received): void {
                $received[] = $changed;
            },
        );

        return function () use (&$received): array {
            return $received;
        };
    }
}
