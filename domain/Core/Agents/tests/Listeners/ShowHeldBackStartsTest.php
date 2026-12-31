<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Events\TurnsHeldBack;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\ShowHeldBackStarts;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LinesUpTurns;

#[TestSubject(ShowHeldBackStarts::class)]
final class ShowHeldBackStartsTest extends EngineTestCase
{
    use LinesUpTurns;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_start_no_worker_took_says_that_it_waits_for_a_free_place(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $expected = new RecordAgentStartCommand($agent->actorId(), $inboxId, StartObservation::expected());

        $this->journal->dispatched([$expected], function (AgentAssertableJournal $journal): void {
            $this->assertSame(AgentWaitReason::ToBegin, $this->shownReason());
        });

        $this->journal->dispatched([new TurnsHeldBack(1)], function (AgentAssertableJournal $journal): void {
            $this->assertSame(AgentWaitReason::Place, $this->shownReason());
        });
    }

    public function test_news_that_waits_for_a_free_place_says_so_until_its_turn_is_over(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $news = new StartWithNotice($agent->actorId(), $inboxId, 'processes');
        $queue = $this->redisTurns();

        $queue->push($news);

        // Straight to its listener: a river of events keeps a line of turns of its own.
        $this->app->make(Dispatcher::class)->dispatch(new TurnsHeldBack(1));

        $this->assertSame(AgentWaitReason::Place, $this->shownReason());

        // Nothing is held for the agent any more, so the turn ends before it began.
        $this->app->call([$news, 'handle']);

        $this->assertFalse(AgentStart::query()->withStatus(AgentStartStatus::Running)->exists());

        $queue->clear(null);
    }

    /**
     * What the only start waits for now.
     */
    private function shownReason(): AgentWaitReason
    {
        return StartProgressData::waitAmong(AgentStart::query()->sole()->steps->items())->get()->reason;
    }
}
