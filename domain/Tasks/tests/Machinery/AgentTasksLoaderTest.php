<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery;

use App\Assignments\Commands\AssignRecord\AssignRecordCommand;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Data\AgentTasksInput;
use Domain\Tasks\Http\Loaders\AgentTasksLoader;
use Domain\Tasks\Http\View\TaskItem;
use Domain\Tasks\Http\View\TaskListView;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * The tasks one agent holds, as the subagent view's Tasks tab lists them; a task held by another agent is not among
 * them.
 */
#[TestsMachinery(AgentTasksLoader::class)]
final class AgentTasksLoaderTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['users', 'agents', 'tasks', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_the_tasks_an_agent_holds_are_listed_and_another_agents_are_not(): void
    {
        $title = 'Read the code';
        $this->journal->installInboxes()->owner()->idleAgent('Reader')->idleAgent('Writer');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task($title)->task('Write the docs');
        $this->assignTo('Reader', $tasks->taskCalled($title)->assignmentIdentity());
        $this->assignTo('Writer', $tasks->taskCalled('Write the docs')->assignmentIdentity());
        $this->journal->actAs('Owner');

        $records = $this->read('Reader')->items;

        $this->assertSame([$title], array_map(fn (TaskItem $record) => $record->title, $records));
    }

    private function assignTo(string $agent, RecordIdentity $task): void
    {
        $holder = $this->journal->agentCalled($agent)->assigneeIdentity();

        $this->journal->asOwner(new AssignRecordCommand($task, $holder));
    }

    private function read(string $agent): TaskListView
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return $this->app->make(AgentTasksLoader::class)(AgentTasksInput::validateAndCreate(['agentId' => $agentId]));
    }
}
