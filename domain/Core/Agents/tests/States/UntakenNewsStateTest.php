<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Core\Agents\Events\AgentNewsTakenAgain;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\States\UntakenNewsState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Agents\Tests\Support\UsesUpAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UntakenNewsState::class)]
final class UntakenNewsStateTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;
    use UsesUpAccounts;

    private Actor $agent;

    /**
     * @var list<AgentNewsLeftUntaken>
     */
    private array $shown = [];

    private int $takenCount = 0;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();

        Queue::fake([LookForUntakenNews::class, StartWithNotice::class]);

        Event::listen(AgentNewsLeftUntaken::class, function (AgentNewsLeftUntaken $left): void {
            $this->shown[] = $left;
        });

        Event::listen(AgentNewsTakenAgain::class, function (): void {
            $this->takenCount++;
        });

        $this->agent = $this->agentActor();
    }

    public function test_news_nobody_takes_is_shown_after_ten_minutes_and_told_once_more_an_hour_later(): void
    {
        $givenAt = now()->toImmutable();

        $this->give('message:1');
        $this->passes(9);

        $this->assertSame([], $this->shown);

        $this->passes(2);

        $this->assertCount(1, $this->shown);
        $this->assertTrue($this->shown[0]->isToldToOwner);
        $this->assertSame(1, $this->shown[0]->count);
        $this->assertEquals($givenAt, $this->shown[0]->since);

        $this->passes(30);

        $this->assertCount(1, $this->shown);

        $this->passes(31);
        $this->passes(61);

        $this->assertSame([true, true], array_column($this->shown, 'isToldToOwner'));
    }

    public function test_news_the_driver_was_handed_stays_untaken_while_no_turn_starts(): void
    {
        $this->give('message:1');

        $call = HookCall::ofHookType(HookType::WakeRequested);
        $delivered = $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));

        $this->assertTrue($delivered->context->isDefined());

        $this->passes(11);

        $this->assertCount(1, $this->shown);
        $this->assertSame(1, $this->shown[0]->count);
    }

    public function test_news_that_comes_later_counts_from_the_oldest(): void
    {
        $givenAt = now()->toImmutable();

        $this->give('message:1');
        $this->passes(5);

        $this->give('process:2');
        $this->give('reminder:3');

        $this->passes(6);

        $this->assertCount(1, $this->shown);
        $this->assertSame(3, $this->shown[0]->count);
        $this->assertEquals($givenAt, $this->shown[0]->since);
    }

    public function test_a_tool_takes_the_news_before_and_after_it_is_shown(): void
    {
        $this->give('message:1');
        $this->toolRequestOf($this->agent);
        $this->passes(11);

        $this->assertSame([], $this->shown);

        $this->give('message:2');
        $this->passes(11);
        $this->toolRequestOf($this->agent);
        $this->passes(61);

        $this->assertCount(1, $this->shown);
        $this->assertSame(1, $this->takenCount);
    }

    public function test_an_agent_that_is_not_connected_shows_nothing(): void
    {
        $this->give('message:1');

        $this->travel(11)->minutes();
        $this->look();

        $this->assertSame([], $this->shown);
    }

    public function test_an_agent_whose_account_is_used_up_shows_nothing_until_it_starts_again(): void
    {
        $this->give('message:1');
        $this->useUp($this->accountIdOf($this->agent), hours: 1);
        $this->passes(11);

        $this->assertSame([], $this->shown);

        $this->passes(61);

        $this->assertCount(1, $this->shown);
    }

    public function test_an_agent_that_waits_for_a_process_shows_nothing(): void
    {
        $inboxId = $this->openInbox('Work', $this->actor(), $this->agent)->id;
        $processId = $this->backgroundProcessOf($this->agent, $inboxId, 'build', 'npm run build');

        $this->endTurnsOf($this->agent);
        $this->asActor($this->agent, fn () => $this->dispatch(new AwaitProcessCommand($processId, new Some($inboxId))));
        $this->give('message:1');
        $this->passes(11);

        $this->assertSame([], $this->shown);
    }

    /**
     * The account the agent is on.
     */
    private function accountIdOf(Actor $agent): string
    {
        return $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($agent->actorId()))->get()->accountId;
    }

    /**
     * Gives the agent news that starts it, by its source.
     */
    private function give(string $source): void
    {
        $data = HoldAgentNoticeData::new($source, 'Something waits for you.');

        $this->dispatch(new StartWithNoticeCommand($this->agent->actorId(), $data));
    }

    /**
     * Lets the minutes pass while the agent stays connected, and runs the look that is due then.
     */
    private function passes(int $minutes): void
    {
        $this->travel($minutes)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($this->agent->actorId()));
        $this->look();
    }

    /**
     * Runs the newest look that was queued, once its time came.
     */
    private function look(): void
    {
        $job = Queue::pushed(LookForUntakenNews::class)->last();

        if ($job !== null && ! now()->isBefore($job->dueAt->startOfSecond())) {
            $this->app->call([$job, 'handle']);
        }
    }
}
