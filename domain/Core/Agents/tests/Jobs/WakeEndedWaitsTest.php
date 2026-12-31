<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\WakeEndedWaits;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WakeEndedWaits::class)]
final class WakeEndedWaitsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    /**
     * Loses the ordinary word of the end, and holds the turn that would start.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([DeliverNotice::class]);
    }

    #[TestWith([30, 2], 'a while ago')]
    #[TestWith([5, 1], 'just now, while its word is on the way')]
    #[TestWith([1200, 1], 'long ago')]
    public function test_an_agent_that_still_waits_for_an_ended_process_is_notified_again(int $seconds, int $notices): void
    {
        $agent = $this->agentActor();
        $processId = $this->waitedFor($agent);

        $this->finishProcess($processId, 0);
        $this->travel($seconds)->seconds();
        $this->app->call([new WakeEndedWaits(), 'handle']);
        $this->app->call([new WakeEndedWaits(), 'handle']);

        // The end itself gave the first one.
        Queue::assertPushed(DeliverNotice::class, $notices);
    }

    public function test_a_process_that_still_runs_wakes_nobody(): void
    {
        $agent = $this->agentActor();
        $this->waitedFor($agent);

        $this->travel(1)->minutes();
        $this->app->call([new WakeEndedWaits(), 'handle']);

        Queue::assertNotPushed(DeliverNotice::class);
    }

    public function test_it_asks_one_query_while_no_agent_waits(): void
    {
        $queries = $this->questionsOf(fn () => $this->app->call([new WakeEndedWaits(), 'handle']));

        $this->assertCount(1, $queries);
    }

    /**
     * A background process the agent started and waits for.
     */
    private function waitedFor(Actor $agent): string
    {
        $this->actor();

        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the test suite', 'npm test');
        $await = new AwaitProcessCommand($processId, new Some(self::INBOX_ID));

        $this->asActor($agent, fn () => $this->dispatch($await));

        return $processId;
    }
}
