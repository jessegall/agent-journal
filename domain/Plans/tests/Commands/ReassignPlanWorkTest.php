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
use Domain\Plans\Commands\ReassignPlanWork\ReassignPlanWorkCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A user hands a phase's work given out at once to another holder: the phase and its open tasks move to them
 * together.
 */
#[TestsCommand(ReassignPlanWorkCommand::class)]
final class ReassignPlanWorkTest extends TestCase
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
    ];

    private AssigneeIdentity $builder;

    private Phase $working;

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

        $this->working = $plans->phaseCalled('Working');
    }

    public function test_a_phase_cascade_moves_to_the_new_holder_with_its_tasks(): void
    {
        $root = $this->assignWork($this->working->assignmentIdentity(), $this->builder)->outcomes[0]->current;

        $reviewer = AssigneeIdentity::of(
            $this->journal->idleAgent('Reviewer', 'read-only-subagent')->agentCalled('Reviewer'),
        );

        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        $this->app->make(CommandBus::class)->run(
            new ReassignPlanWorkCommand($this->working->assignmentIdentity(), $root->reference, $reviewer),
        );

        $assignmentRecord = AssignmentRecord::query()->pluck('holder_id');
        $this->assertSame([$reviewer->id, $reviewer->id], $assignmentRecord->all());
    }

    private function assignWork(RecordIdentity $root, AssigneeIdentity $recipient): AssignmentResult
    {
        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        return $this->app->make(CommandBus::class)->run(new AssignPlanWorkCommand($root, $recipient))->get();
    }
}
