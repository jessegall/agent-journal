<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Http\Filters\ProcessListFilter;
use App\Mcp\JournalServer;
use App\Mcp\Tools\IndexProcessesTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexProcessesTool::class)]
final class IndexProcessesToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    #[WritesRecords('more ended processes than a test has time to run')]
    public function test_a_late_page_of_ended_processes_reads_a_bounded_number(): void
    {
        Queue::fake();
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $id = $this->backgroundProcessOf($agent, $inbox->id, 'Build', 'build');
        $this->finishProcess($id, 0);

        DB::statement(<<<'SQL'
            insert into processes
            select (jsonb_populate_record(null::processes, to_jsonb(processes) || jsonb_build_object(
                'id', lpad(n::text, 26, 'e'), 'number', 1000 + n, 'tool_call_id', 'copy-' || n,
                'journal_work', null
            ))).*
            from processes, generate_series(1, 1000) as n where id = ?
            SQL, [$id]);

        $read = $this->recordsReadFrom('processes', fn () => $this->asActor(
            $agent,
            static fn () => JournalServer::tool(IndexProcessesTool::class, [
                'filter' => ProcessListFilter::All->value,
                'page' => 40,
            ])->assertHasNoErrors(),
        ));

        // The default retention keeps 1,000 processes after pruning.
        $this->assertLessThan(2100, $read);
    }

    public function test_an_agent_lists_its_own_processes_that_run_or_wait_and_the_ended_ones_when_it_asks(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agent = $this->agentActor();
        $other = $this->agentActor();
        $inboxId = $this->openInbox('Talk', [$user, $agent, $other])->id;
        $endedId = $this->backgroundProcessOf($agent, $inboxId, 'Old build', 'npm run build');

        $this->backgroundProcessOf($agent, $inboxId, 'Frontend tests', 'npm test');
        $this->backgroundProcessOf($other, $inboxId, 'Work of another', 'npm test');

        $this->finishProcess($endedId, 0);

        $this->asActor($agent, static function (): void {
            JournalServer::tool(IndexProcessesTool::class)
                ->assertHasNoErrors()
                ->assertSee('Frontend tests')
                ->assertDontSee(['Old build', 'Work of another']);

            JournalServer::tool(IndexProcessesTool::class, ['filter' => ProcessListFilter::All->value])
                ->assertSee(['Frontend tests', 'Old build'])
                ->assertDontSee('Work of another');
        });

        $lists = $this->queriesOn('processes', fn () => $this->asActor(
            $agent,
            static fn () => JournalServer::tool(IndexProcessesTool::class),
        ));

        $whole = array_filter($lists, static fn (string $sql): bool => str_contains($sql, 'select * from'));

        $this->assertSame([], $whole, 'A list shows nothing of what a process printed, so it loads none of it.');
    }
}
