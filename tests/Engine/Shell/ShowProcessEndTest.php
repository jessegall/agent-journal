<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\ShowProcessEnd\ShowProcessEndCommand;
use App\Engine\Shell\Events\ProcessEndShown;
use App\Engine\States\Contracts\ToolCallerReader;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowProcessEndCommand::class)]
final class ShowProcessEndTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    /**
     * One look at the process, three at whether a native child works, and five to keep the mark and take back the notice.
     */
    private const int MOST_QUERIES = 9;

    #[TestWith([true, false, true])]
    #[TestWith([false, false, false])]
    #[TestWith([true, true, false])]
    public function test_an_end_counts_as_shown_once_it_is_there_and_no_native_child_may_have_read_it(
        bool $hasEnded,
        bool $isNativeAtWork,
        bool $isShown,
    ): void {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB', 'the tests', 'npm test');

        if ($hasEnded) {
            $this->finishProcess($processId, 0);
        }

        $callers = $this->mock(ToolCallerReader::class)->shouldIgnoreMissing();

        $callers->shouldReceive('hasNativeAtWork')->andReturn($isNativeAtWork);

        $this->recordEvents();

        $this->dispatch(new ShowProcessEndCommand($agent->actorId(), $processId));

        if ($isShown) {
            $this->assertRaised(ProcessEndShown::class);
        } else {
            $this->assertNotRaised(ProcessEndShown::class);
        }
    }

    public function test_it_costs_a_few_queries_and_reading_a_process_that_goes_on_costs_none_of_them(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB', 'the tests', 'npm test');
        $read = static fn () => JournalServer::tool(ReadProcessTool::class, ['process' => $processId]);

        $this->assertCount(1, $this->queriesOn('actor_frames', fn () => $this->asActor($agent, $read)));

        $this->finishProcess($processId, 0);

        $shown = new ShowProcessEndCommand($agent->actorId(), $processId);

        $queries = $this->questionsOf(fn () => $this->dispatch($shown));

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($queries));
        $this->assertStringNotContainsString('select * from "processes"', implode("\n", $queries));
    }
}
