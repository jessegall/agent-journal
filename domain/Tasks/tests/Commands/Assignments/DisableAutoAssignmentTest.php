<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands\Assignments;

use App\Actors\ActorReference;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Commands\DisableAutoAssignment\DisableAutoAssignmentCommand;
use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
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

/**
 * The owner switches an agent's candidates off at the revision they read.
 */
#[TestsCommand(DisableAutoAssignmentCommand::class)]
final class DisableAutoAssignmentTest extends TestCase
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

    public function test_an_enabled_candidates_is_switched_off(): void
    {
        $candidates = new CandidatesReference('tasks.named', null, [Task::factory()->create()->id]);
        $this->runCommand(new EnableAutoAssignmentCommand(new AutoAssignmentInput($this->key, $candidates, 1), 0));

        $this->runCommand(new DisableAutoAssignmentCommand($this->key, 1));

        $this->assertFalse($this->fact()->isEnabled);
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
}
