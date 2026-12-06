<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\AssignPlanWork\AssignPlanWorkCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;

/**
 * A user gives out a plan's work at once: the plan, its unfinished phases, an empty phase and their open tasks take
 * the holder and a phase whose tasks are all over is skipped; a task that vanished aborts the whole of it, and work
 * added later takes no holder from it.
 */
#[TestsCommand(AssignPlanWorkCommand::class)]
final class AssignPlanWorkTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'agents',
        'agent_stacks',
        'inboxes',
        'inbox_members',
        'tasks',
        'plans',
        'phases',
        'phase_tasks',
        'assignments',
        'number_groups',
        'shell_receipts',
        'agent_sessions',
        'session_tokens',
    ];

    private AssigneeIdentity $builder;

    private Plan $plan;

    private Phase $working;

    private Phase $empty;

    private Task $open;

    private TestStart $subagent;

    private TestStart $main;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Builder', 'read-only-subagent');
        $this->builder = AssigneeIdentity::of($this->journal->agentCalled('Builder'));

        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)
            ->task('Open')
            ->finishedTask('Finished')
            ->cancelledTask('Cancelled');

        $plans = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan
                ->addPhase('Working')->withPhase('Working', fn (TestPhase $phase) => $phase
                ->withTasks($tasks->taskCalled('Open')->assignmentIdentity()))->addPhase('Over'))
            ->withPhase('Over', fn (TestPhase $phase) => $phase
                ->withTasks(
                    $tasks->taskCalled('Finished')->assignmentIdentity(),
                    $tasks->taskCalled('Cancelled')->assignmentIdentity(),
                ))
            ->withPlan('Release', fn (TestPlan $plan) => $plan->addPhase('Empty'));

        $this->plan = $plans->planCalled('Release');
        $this->open = $tasks->taskCalled('Open');

        [$this->working, $this->empty] = [
            $plans->phaseCalled('Working'),
            $plans->phaseCalled('Empty'),
        ];
    }

    public function test_a_plan_cascade_gives_its_unfinished_phases_and_tasks_and_skips_a_finished_phase(): void
    {
        $result = $this->assignWork($this->plan->assignmentIdentity(), $this->builder);

        $this->assertCount(4, $result->changes);

        $assignmentRecord = AssignmentRecord::query()->get();

        $this->assertEqualsCanonicalizing([
            [Plan::linkType(), $this->plan->id],
            [Phase::linkType(), $this->working->id],
            [Phase::linkType(), $this->empty->id],
            ['tasks.task', $this->open->id],
        ], $assignmentRecord->map(
            fn (AssignmentRecord $record) => [
                $record->record_type,
                $record->record_id,
            ],
        )->all());
    }

    public function test_a_task_that_vanished_from_a_phase_aborts_the_cascade(): void
    {
        PhaseTask::query()->insert(
            [
                'id' => strtolower((string) Str::ulid()),
                'phase_id' => $this->working->id,
                'task_id' => TestId::of(99999),
                'position' => 2,
            ],
        );

        $this->assertThrows(
            fn () => $this->assignWork($this->plan->assignmentIdentity(), $this->builder),
            TaskMissing::class,
        );

        $assignmentRecord = AssignmentRecord::query()->count();
        $this->assertSame(0, $assignmentRecord);
    }

    public function test_work_added_after_a_cascade_takes_no_holder_from_it(): void
    {
        $this->assignWork($this->plan->assignmentIdentity(), $this->builder);
        $late = Task::factory()->create(['title' => 'Added later']);

        $this->planStructure()->addTasksAtRevision($this->working, $this->working->revision, [$late->id]);
        Phase::create($this->plan, 'Added later');

        $assignmentRecord2 = AssignmentRecord::query()->count();
        $this->assertSame(4, $assignmentRecord2);

        $assignmentRecord = AssignmentRecord::query()->where('record_type', 'tasks.task')->where('record_id', $late->id)->exists();

        $this->assertFalse(
            $assignmentRecord,
        );
    }

    private function assignWork(RecordIdentity $root, AssigneeIdentity $recipient): AssignmentResult
    {
        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        return $this->app->make(CommandBus::class)->run(new AssignPlanWorkCommand($root, $recipient))->get();
    }

    private function planStructure(): PlanStructureEditor
    {
        return $this->app->make(PlanStructureEditor::class);
    }

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class, TasksDomain::class);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
