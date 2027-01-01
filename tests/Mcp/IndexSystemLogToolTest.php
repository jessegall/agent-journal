<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Http\Filters\SystemLogFilter;
use App\Mcp\JournalServer;
use App\Mcp\Tools\IndexSystemLogTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSystemLog;

#[TestSubject(IndexSystemLogTool::class)]
final class IndexSystemLogToolTest extends EngineTestCase
{
    use SeedsSystemLog;
    use SeedsAccounts;
    use CountsDatabaseQueries;

    #[WritesRecords('more log entries than a test has time to write')]
    public function test_a_late_page_of_the_log_reads_the_pruned_table(): void
    {
        $this->actingOwner();
        $id = $this->loggedError('baseline');

        DB::statement(<<<'SQL'
            insert into system_log_entries
            select (jsonb_populate_record(null::system_log_entries, to_jsonb(system_log_entries) || jsonb_build_object(
                'id', lpad(n::text, 26, 'e'), 'fingerprint', md5(n::text)
            ))).*
            from system_log_entries, generate_series(1, 1000) as n where id = ?
            SQL, [$id]);

        DB::statement('analyze system_log_entries');
        $plan = DB::select(<<<'SQL'
            explain (analyze, format text)
            select id from system_log_entries order by last_logged_at desc, id desc limit 20 offset 780
            SQL);

        $lines = array_map(static fn (object $line): string => $line->{'QUERY PLAN'}, $plan);

        $this->assertStringContainsString('Seq Scan on system_log_entries', implode("\n", $lines));

        $read = $this->recordsReadFrom('system_log_entries', static function (): void {
            JournalServer::tool(IndexSystemLogTool::class, ['page' => 40])->assertHasNoErrors();
        });

        // The default retention keeps the newest 1,000 entries, so the count reads at most that many once pruning runs.
        $this->assertLessThan(2100, $read);
    }

    public function test_an_agent_finds_what_was_logged_by_its_severity_and_its_words(): void
    {
        $this->actingOwner();

        $this->loggedWarning('slow-answer');
        $this->loggedError('broken-answer');
        $this->loggedError('broken-image');

        JournalServer::tool(IndexSystemLogTool::class, [
            'filter' => SystemLogFilter::Errors->value,
            'words' => 'answer',
        ])
            ->assertHasNoErrors()
            ->assertSee('broken-answer')
            ->assertDontSee('slow-answer')
            ->assertDontSee('broken-image');
    }

    public function test_the_list_gives_a_line_on_each_entry_and_never_the_calls_of_an_exception(): void
    {
        $this->actingOwner();

        $this->loggedException(new LogicException('broken-answer '.str_repeat('word ', 200)));

        JournalServer::tool(IndexSystemLogTool::class, [])
            ->assertHasNoErrors()
            ->assertSee('broken-answer')
            ->assertSee('LogicException')
            ->assertDontSee('trace')
            ->assertDontSee(str_repeat('word ', 80));
    }

    public function test_only_an_owners_agent_sees_entries_and_their_total(): void
    {
        $this->actingOwner();
        $ownerAgent = $this->agentActor();
        $this->loggedError('private-log-entry');

        $this->asActor($ownerAgent, static function (): void {
            JournalServer::tool(IndexSystemLogTool::class, ['words' => 'private-log-entry'])
                ->assertHasNoErrors()
                ->assertSee('private-log-entry')
                ->assertSee('"total":1');
        });

        $this->actor();
        $otherAgent = $this->agentActor();

        $this->asActor($otherAgent, static function (): void {
            JournalServer::tool(IndexSystemLogTool::class, ['words' => 'private-log-entry'])
                ->assertHasNoErrors()
                ->assertDontSee('private-log-entry')
                ->assertSee('"total":0');
        });
    }
}
