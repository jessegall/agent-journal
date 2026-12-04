<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Reads;

use App\Agents\Data\AgentRecordPageData;
use App\Agents\Data\AgentRecordsInput;
use App\Agents\Exceptions\AgentRecordListMissing;
use App\Assignments\Commands\AssignRecord\AssignRecordCommand;
use App\Http\Loaders\Agents\AgentRecordsLoader;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Tests\Support\CommitsHookRows;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\TestCase;

/**
 * One page of an agent's records in one list tab of its page, here the tasks it holds: searched on the server, with
 * how many match in all; a list no domain offers is refused.
 */
#[TestsRead(AgentRecordsLoader::class)]
final class AgentRecordsLoaderTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['users', 'agents', 'tasks', 'inboxes', 'inbox_members', 'assignments', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_the_tasks_tab_lists_only_the_agents_tasks_and_narrows_them_by_the_search(): void
    {
        $this->journal->installInboxes()->owner()->idleAgent('Reader')->idleAgent('Writer');
        $tasks = $this->journal->fixtures(TaskFixtures::class)
            ->task('Read the code')
            ->task('Read the docs')
            ->task('Write the docs');
        $this->assignTo('Reader', $tasks->taskCalled('Read the code')->assignmentIdentity());
        $this->assignTo('Reader', $tasks->taskCalled('Read the docs')->assignmentIdentity());
        $this->assignTo('Writer', $tasks->taskCalled('Write the docs')->assignmentIdentity());
        $this->journal->actAs('Owner');

        $all = $this->read('Reader', '');
        $searched = $this->read('Reader', 'code');

        $this->assertSame(2, $all->total);
        $this->assertCount(2, $all->rows);
        $this->assertSame(1, $searched->total);
        $this->assertSame((string) $tasks->taskCalled('Read the code')->number, $searched->rows[0]->key);
    }

    public function test_a_list_no_domain_offers_is_refused(): void
    {
        $this->journal->installInboxes()->owner()->idleAgent('Reader');
        $this->journal->actAs('Owner');

        $this->expectException(AgentRecordListMissing::class);

        $this->read('Reader', '', 'missing');
    }

    private function assignTo(string $agent, RecordIdentity $task): void
    {
        $holder = $this->journal->agentCalled($agent)->assigneeIdentity();

        $this->journal->asOwner(new AssignRecordCommand($task, $holder));
    }

    private function read(string $agent, string $search, string $list = 'tasks'): AgentRecordPageData
    {
        $agentId = $this->journal->agentCalled($agent)->id;
        $input = AgentRecordsInput::validateAndCreate(['agentId' => $agentId, 'list' => $list, 'search' => $search]);

        return $this->app->make(AgentRecordsLoader::class)($input);
    }
}
