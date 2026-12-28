<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Http\Filters\ProcessListFilter;
use App\Mcp\JournalServer;
use App\Mcp\Tools\IndexProcessesTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexProcessesTool::class)]
final class IndexProcessesToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use StartsBackgroundProcesses;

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
