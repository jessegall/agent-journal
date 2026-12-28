<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Listeners\ShowAgentTurn;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentTurn::class)]
final class ShowAgentTurnTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsStarts;
    use SeedsToolCalls;

    public function test_the_viewers_get_the_turn_and_who_they_are_is_kept_no_longer_than_the_run(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$owner, $agent])->id;
        $members = $this->app->make(ChatMemberCache::class);

        Event::fake([ChatAgentTurnShown::class]);

        $runId = $this->startChatRun($agent, $chatId);

        Event::assertDispatched(
            ChatAgentTurnShown::class,
            static fn (ChatAgentTurnShown $shown): bool => $shown->viewerIds === [$owner->actorId()],
        );

        $this->assertSame([], $this->queriesOn('inbox_members', static fn () => $members->idsOf($chatId)));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertCount(1, $this->queriesOn('inbox_members', static fn () => $members->idsOf($chatId)));
    }

    public function test_the_run_of_the_chat_is_read_once_for_its_turn_and_its_text(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);
        $listener = $this->app->make(ShowAgentTurn::class);
        $changed = new DriverRunStopRequested($runId, $agent->actorId(), InboxSubject::of($chatId));

        $runs = $this->queriesOn('driver_runs', static fn () => $listener->handle($changed));

        $this->assertCount(1, preg_grep('/"subject" in/', $runs));
    }

    public function test_the_stop_button_works_in_the_browser_when_the_agent_reaches_the_journal_by_another_name(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$owner, $agent])->id;

        URL::useOrigin(config('journal.docker.journal_origin'));

        Event::fake([ChatAgentTurnShown::class]);

        $this->startChatRun($agent, $chatId);

        Event::assertDispatched(
            ChatAgentTurnShown::class,
            static fn (ChatAgentTurnShown $shown): bool => str_starts_with($shown->turn->stop->get()->url, '/actions/'),
        );
    }

    public function test_the_viewers_are_told_at_each_tool_whether_the_agent_works_or_thinks(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);

        Event::fake([ChatAgentTurnShown::class]);

        $this->finishTool($runId, 'one', ['command' => 'npm test'], []);

        $isThinking = Event::dispatched(ChatAgentTurnShown::class)
            ->map(static fn (array $sent): bool => $sent[0]->turn->isThinking);

        $this->assertSame([false, true], $isThinking->values()->all());
    }

    public function test_the_viewers_are_told_when_the_start_is_over_and_the_agent_works(): void
    {
        $agent = $this->agentStartingAt(StartStep::StartDriver, $this->actor());
        $chatId = $this->startOf($agent)->inbox_id;

        $this->startChatRun($agent, $chatId);

        Event::fake([ChatAgentTurnShown::class]);

        $this->startFor($agent, $chatId, StartObservation::running([StartStep::ReadPrompt], StartCause::First));

        $shown = Event::dispatched(ChatAgentTurnShown::class)->last()[0];

        $this->assertTrue($shown->turn->isWorking);
    }
}
