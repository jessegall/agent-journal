<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands\Assignments;

use App\Actors\ActorReference;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Commands\ConfigureAutoAssignment\ConfigureAutoAssignmentCommand;
use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Assignments\Exceptions\AutoAssignmentCandidatesUnknown;
use App\Assignments\Exceptions\InvalidRecordIds;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;
use App\Support\Data\CandidatesReference;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Support\Assignments\OpenTaskCandidatesFactory;
use Domain\Tasks\Support\TaskType;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * candidates that is not offered or not valid leaves the agent's candidates as it was.
 */
#[TestsCommand(ConfigureAutoAssignmentCommand::class)]
final class ConfigureAutoAssignmentTest extends TestCase
{
    use CommitsHookRecords;

    private TestStart $worker;

    private AutoAssignmentKey $key;

    private const array TABLES = [
        'users',
        'agents',
        'agent_sessions',
        'session_tokens',
        'tasks',
        'auto_assignments',
        'shell_receipts',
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

    public function test_a_candidates_that_is_not_offered_or_not_valid_leaves_the_fact_as_it_was(): void
    {
        $this->runCommand(new EnableAutoAssignmentCommand(new AutoAssignmentInput($this->key, self::open(), 2), 0));
        $class = new CandidatesReference(OpenTaskCandidatesFactory::class, null, []);

        $this->assertThrows(
            fn () => $this->runCommand(new ConfigureAutoAssignmentCommand(new AutoAssignmentInput($this->key, $class, 4), 1)),
            AutoAssignmentCandidatesUnknown::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(new ConfigureAutoAssignmentCommand(
                new AutoAssignmentInput($this->key, new CandidatesReference('plans.unknown', null, []), 4),
                1,
            )),
            AutoAssignmentCandidatesUnknown::class,
        );

        $this->assertThrows(
            fn () => new CandidatesReference('tasks.named', null, array_map(TestIds::of(...), range(1, 1001))),
            InvalidRecordIds::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(new ConfigureAutoAssignmentCommand(
                new AutoAssignmentInput($this->key, new CandidatesReference('tasks.named', null, [TestIds::of(99)]), 4),
                1,
            )),
            TaskMissing::class,
        );

        $fact = $this->fact();
        $this->assertTrue($fact->candidates->isSameAs(self::open()));
        $this->assertSame(2, $fact->size);
        $this->assertSame(1, $fact->revision);
    }

    /**
     * @param  Command<AutoAssignmentChange>  $command
     */
    private function runCommand(Command $command): AutoAssignmentChange
    {
        return $this->app->make(CommandBus::class)->run($command);
    }

    private function resolver(): AutoAssignmentRepository
    {
        return $this->app->make(AutoAssignmentRepository::class);
    }

    private function fact(): AutoAssignmentFact
    {
        return $this->resolver()->forActor($this->key)->get();
    }

    private static function open(): CandidatesReference
    {
        return new CandidatesReference('tasks.open', null, []);
    }
}
