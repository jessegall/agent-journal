<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Models;

use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(Agent::class)]
final class AgentTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use CountsRowsRead;
    use RecordsNativeChildren;

    #[WritesRecords('more related agents than a test has time to start')]
    public function test_actor_ids_of_a_large_family_are_read_without_repeating_earlier_parts(): void
    {
        $host = $this->host();

        DB::statement(<<<'SQL'
            insert into actors (id)
            select lpad(made.number::text, 26, 'a') from generate_series(1, 1001) as made (number)
            SQL);

        DB::statement(<<<'SQL'
            insert into agents (
                id, actor_id, number, name, driver, model, effort, account_id, parent_id, owner_actor_id, origin_subject
            )
            select lpad(made.number::text, 26, '0'), lpad(made.number::text, 26, 'a'), 1000 + made.number,
                agents.name, agents.driver, agents.model, agents.effort, agents.account_id, agents.id,
                agents.owner_actor_id, 'inbox:123'
            from agents, generate_series(1, 1001) as made (number) where agents.id = ?
            SQL, [$host->id]);

        DB::statement('analyze agents');

        $query = Agent::query()->below($host->actorId)->newestNumberFirst()->offset(500)->limit(500);

        $query->select(['actor_id', 'id']);

        $read = $this->rowsReadBy($query->toSql(), $query->getBindings());

        $after = Agent::query()->below($host->actorId)->where('id', '>', str_pad('500', 26, '0', STR_PAD_LEFT))
            ->orderBy('id')->limit(500)->select(['actor_id', 'id']);

        $cursorRead = $this->rowsReadBy($after->toSql(), $after->getBindings());

        $this->assertLessThan($read, $cursorRead);

        $ids = $this->domain(AgentsApi::class)->findMany(AgentFilters::below($host->actorId), new ActorIds(inIdOrder: true));

        $this->assertCount(1001, $ids);

        $limited = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::below($host->actorId)->limit(10),
            new ActorIds(inIdOrder: true),
        );

        $this->assertCount(10, $limited);

        $under = Agent::query()->underSubject('inbox:123')->newestNumberFirst()->offset(500)->limit(500);

        $under->select(['actor_id', 'id']);

        $offsetRead = $this->rowsReadBy($under->toSql(), $under->getBindings());

        $after = Agent::query()->underSubject('inbox:123')->where('id', '>', str_pad('500', 26, '0', STR_PAD_LEFT))
            ->orderBy('id')->limit(500)->select(['actor_id', 'id']);

        $cursorRead = $this->rowsReadBy($after->toSql(), $after->getBindings());

        $this->assertLessThan(5000, $offsetRead);
        $this->assertLessThan($offsetRead, $cursorRead);
        $this->assertLessThan(5000, $cursorRead);

        $started = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::startedUnder('inbox:123'),
            new ActorIds(inIdOrder: true),
        );

        $this->assertCount(1001, $started);
    }

    #[WritesRecords('more unrelated agents than a test has time to start')]
    public function test_finding_agents_under_a_subject_reads_only_their_family(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $subject = InboxSubject::of('123');

        $this->copyAgent($child->id, 600);

        DB::table('agents')->where('native_key', 'like', 'copy-%')->update(['parent_id' => DB::raw('id')]);
        DB::table('agents')->where('id', $child->id)->update(['origin_subject' => $subject]);

        DB::statement('analyze agents');

        $query = Agent::query()->underSubject($subject);

        $this->assertSame([$child->id], $query->pluck('id')->all());
        $this->assertLessThan(100, $this->rowsReadBy($query->toSql(), $query->getBindings()));
    }

    public function test_a_list_of_four_native_agents_asks_no_more_than_a_list_of_one(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $this->play($runId, 'claude', 'subagent start', 'child-1');

        $ofOne = $this->queriesForAgents(2);

        foreach (['child-2', 'child-3', 'child-4'] as $childId) {
            $this->play($runId, 'claude', 'subagent start', $childId);
        }

        $this->assertSame($ofOne, $this->queriesForAgents(5));
    }

    #[WritesRecords('an agent of an older version, from before each had a user')]
    public function test_a_child_without_a_user_gets_the_user_of_the_agent_above_it(): void
    {
        $host = $this->host();
        $userId = $this->current()->actor()->actorId();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $grandchild = $this->host();
        $worker = $this->host();
        $alone = $this->host();

        $changes = [
            $child->id => ['owner_actor_id' => null],
            $grandchild->id => [
                'owner_actor_id' => null,
                'parent_id' => $child->id,
            ],
            $worker->id => ['owner_actor_id' => $grandchild->actorId],
            $alone->id => ['owner_actor_id' => null],
        ];

        foreach ($changes as $agentId => $values) {
            DB::table('agents')->where('id', $agentId)->update($values);
        }

        $path = 'domain/Core/Agents/database/migrations/2027_01_21_100000_give_every_subagent_the_user_of_its_agent.php';
        $migration = require base_path($path);

        $migration->up();

        foreach ([$host, $child, $grandchild, $worker] as $agent) {
            $this->assertSame($userId, Agent::ownerIdOf($agent->actorId)->get());
        }

        $this->assertTrue(Agent::ownerIdOf($alone->actorId)->isEmpty());
    }

    #[WritesRecords('more agents under one parent than a test has time to start')]
    public function test_a_large_family_is_read_once_for_each_step_down_and_not_for_each_agent_in_it(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->copyAgent($child->id, 400);

        $before = self::recordsReadSoFarFrom('agents');

        $family = Agent::query()->below($host->actorId)->pluck('id');

        $read = self::recordsReadSoFarFrom('agents') - $before;

        $this->assertCount(401, $family);
        $this->assertLessThan(10 * 401, $read);
    }

    /**
     * Writes the agent as many times more, each under the same parent, and has the database count what the table holds.
     */
    private function copyAgent(string $agentId, int $times): void
    {
        DB::statement('set local session_replication_role = replica');

        DB::statement(<<<'SQL'
            insert into agents
            select (jsonb_populate_record(null::agents, to_jsonb(agents) || jsonb_build_object(
                'id', lpad(copy::text, 26, '0'),
                'actor_id', lpad(copy::text, 26, 'a'),
                'native_key', 'copy-' || copy,
                'number', 1000 + copy
            ))).*
            from agents, generate_series(1, ?) as copy
            where agents.id = ?
            SQL, [$times, $agentId]);

        DB::statement('set local session_replication_role = default');
        DB::statement('analyze agents');
    }

    /**
     * How many queries the list of every agent takes, which holds the expected number of them.
     */
    private function queriesForAgents(int $expected): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $agents = $this->domain(AgentsApi::class)->findMany(AgentFilters::all()->limit(10));

        DB::disableQueryLog();

        $this->assertCount($expected, $agents);

        return count(DB::getQueryLog());
    }
}
