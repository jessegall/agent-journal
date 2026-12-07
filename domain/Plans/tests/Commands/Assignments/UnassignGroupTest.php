<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands\Assignments;

use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\AssignGroup\AssignGroupCommand;
use App\Assignments\Commands\UnassignGroup\UnassignGroupCommand;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Support\PlanAssignmentGroup;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A group held as the caller saw its root held loses its holder: the root and every unfinished record together.
 */
#[TestsCommand(UnassignGroupCommand::class)]
final class UnassignGroupTest extends TestCase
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

    private RecordIdentity $phase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Builder', 'read-only-subagent');
        $this->builder = AssigneeIdentity::of($this->journal->agentCalled('Builder'));
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Open');
        $open = $tasks->taskCalled('Open')->assignmentIdentity();
        $plans = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan->addPhase('Working'))
            ->withPhase('Working', fn (TestPhase $phase) => $phase->withTasks($open));
        $this->phase = $plans->phaseCalled('Working')->assignmentIdentity();
    }

    public function test_the_root_and_its_records_lose_their_holder_together(): void
    {
        $given = $this->journal->run(new AssignGroupCommand($this->builder, $this->group()))->get();
        $root = $given->outcomes[0]->current->reference;

        $this->journal->run(new UnassignGroupCommand($root, $this->group()));

        $this->assertSame([], $this->holderIds());
    }

    private function group(): AssignmentGroup
    {
        return $this->app->make(PlanAssignmentGroup::class)->for($this->phase);
    }

    /**
     * @return list<string>
     */
    private function holderIds(): array
    {
        return array_values(AssignmentRecord::query()->pluck('holder_id')->all());
    }
}
