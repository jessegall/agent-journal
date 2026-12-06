<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands\Assignments;

use App\Access\Dtos\TrustedEntryAuthority;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Actors\SystemActor;
use App\Assignments\AutoAssignmentOutcome;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Assignments\Commands\FillAutoAssignment\FillAutoAssignmentCommand;
use App\Assignments\Contracts\CleanupAssignmentWriter;
use App\Assignments\Enums\AutoAssignmentOutcomeType;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\CommandBus;
use App\Bus\Enums\CommandEntry;
use App\Domains\Contracts\DomainAvailability;
use App\Records\Models\AssignmentRecord;
use App\States\Engine\Engine\EngineAccess;
use App\States\Engine\Exceptions\EngineAccessRefused;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;
use App\Support\Data\CandidatesReference;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskType;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(FillAutoAssignmentCommand::class)]
final class FillAutoAssignmentTest extends TestCase
{
    use CommitsHookRecords;

    private TestStart $worker;

    private AutoAssignmentKey $key;

    private const array TABLES = [
        'assignments',
        'auto_assignments',
        'shell_receipts',
        'tasks',
        'agents',
        'agent_sessions',
        'session_tokens',
        'users',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Worker', 'writing-subagent')->startSession('Worker', 'Worker');
        $this->worker = $this->journal->testStartCalled('Worker');
        $this->key = new AutoAssignmentKey(ActorReference::of($this->worker->agent), TaskType::linkType());
        $this->journal->actAs('Owner');
    }

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_a_fill_takes_one_slot_and_later_fills_leave_the_full_fact_unchanged(): void
    {
        Task::factory()->count(2)->create();
        $this->enable($this->key);
        $first = $this->fill($this->key);
        $served = $this->fact()->lastServedAt;

        $this->assertSame(AutoAssignmentOutcomeType::Assigned, $first->type);
        $this->assertNotNull($first->record);
        $this->assertNotNull($served);
        $this->assertSame(AutoAssignmentOutcomeType::Full, $this->fill($this->key)->type);
        $this->assertEquals($served, $this->fact()->lastServedAt);
        $this->assertSame(1, AssignmentRecord::query()->forRecord($first->record)->count());
        $this->assertSame(1, $this->fact()->revision);
    }

    public function test_off_inactive_and_disabled_domains_do_not_assign(): void
    {
        $this->assertSame(AutoAssignmentOutcomeType::Off, $this->fill($this->key)->type);
        $this->journal->actAs('Owner');
        $inactive = ActorReference::of($this->journal->idleAgent('Inactive', 'writing-subagent')->agentCalled('Inactive'));
        $key = new AutoAssignmentKey($inactive, $this->key->assignableType);
        $this->enable($key);
        $this->enable($this->key);
        Task::factory()->create();

        $this->assertSame(AutoAssignmentOutcomeType::Unavailable, $this->fill($key)->type);
        $domains = $this->mock(DomainAvailability::class);
        $domains->shouldReceive('isEnabled')->with('Tasks')->once()->andReturn(false);
        $this->assertSame(AutoAssignmentOutcomeType::Unavailable, $this->fill($this->key)->type);
        $this->assertNull($this->fact()->lastServedAt);
    }

    public function test_a_nested_assignment_conflict_does_not_mark_the_fact_served(): void
    {
        $record = Task::factory()->create()->assignmentIdentity();
        $this->enable($this->key);

        $this->mock(CleanupAssignmentWriter::class)->shouldReceive('assignForCleanup')->once()->andThrow(
            AssignmentConflict::heldByAnother($record),
        );

        $this->assertThrows(fn () => $this->fill($this->key), AssignmentConflict::class);
        $this->assertNull($this->fact()->lastServedAt);
        $this->assertSame(1, $this->fact()->revision);
    }

    public function test_a_fill_requires_its_maintenance_capability(): void
    {
        $this->assertThrows(
            fn () => $this->fill($this->key, 'different.scope'),
            EngineAccessRefused::class,
            AssignRecordForCleanupCommand::FILL_SCOPE,
        );
    }

    private function enable(AutoAssignmentKey $key): void
    {
        $input = new AutoAssignmentInput($key, new CandidatesReference('tasks.open', null, []), 1);
        $this->app->make(CommandBus::class)->run(new EnableAutoAssignmentCommand($input, 0));
    }

    private function fill(
        AutoAssignmentKey $key,
        string $scope = AssignRecordForCleanupCommand::FILL_SCOPE,
    ): AutoAssignmentOutcome {
        $this->app->make(CurrentActorSetter::class)->set(new SystemActor(), new TrustedEntryAuthority('engine pass'));
        $access = $this->app->make(EngineAccess::class);

        return $access->withinCleanup($scope, fn () => $this->app->make(CommandEntrance::class)->through(
            CommandEntry::EngineCleanup,
            fn () => $this->app->make(CommandBus::class)->run(new FillAutoAssignmentCommand($key)),
        ));
    }

    private function fact(): AutoAssignmentFact
    {
        return $this->app->make(AutoAssignmentRepository::class)->forActor($this->key)->get();
    }
}
