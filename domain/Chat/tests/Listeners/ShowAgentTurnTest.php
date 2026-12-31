<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Chat\Broadcasts\ChatAgentBarShown;
use Domain\Chat\Broadcasts\ChatAgentTextShown;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Listeners\ShowAgentText;
use Domain\Chat\Listeners\ShowAgentTurn;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\RestingStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentTurn::class)]
final class ShowAgentTurnTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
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

    public function test_a_tool_sends_the_turn_without_its_text_and_asks_not_whether_the_agent_starts(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);

        Event::fake([ChatAgentTurnShown::class, ChatAgentTextShown::class]);

        $starts = $this->queriesOn('agent_starts', function () use ($runId, $agent, $chatId): void {
            $request = new HookCalled(
                $runId,
                $agent->actorId(),
                InboxSubject::of($chatId),
                HookType::ToolRequested->value,
                'hook-1',
                HookDecision::Neutral,
                wasStopped: false,
                changesContext: false,
            );

            $this->app->make(ShowAgentTurn::class)->handle($request);
            $this->app->make(ShowAgentText::class)->handle($request);
        });

        $this->assertSame([], $starts);

        Event::assertDispatchedTimes(ChatAgentTurnShown::class, 1);
        Event::assertNotDispatched(ChatAgentTextShown::class);

        $this->app->make(ShowAgentText::class)
            ->handle(new DriverRunStopRequested($runId, $agent->actorId(), InboxSubject::of($chatId)));

        Event::assertDispatchedTimes(ChatAgentTextShown::class, 1);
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

    public function test_the_turn_offers_no_stop_while_the_agent_stands_still_for_a_compaction(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);

        Event::fake([ChatAgentTurnShown::class]);

        foreach (['PreCompact', 'PostCompact'] as $event) {
            $call = new HookCall($event, [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        }

        $turns = Event::dispatched(ChatAgentTurnShown::class)->map(static fn (array $sent) => $sent[0]->turn);

        $this->assertTrue($turns->first()->stop->isEmpty());
        $this->assertFalse($turns->first()->isOver());
        $this->assertTrue($turns->last()->stop->isDefined());
    }

    public function test_a_native_child_does_not_refresh_its_hosts_turn_when_the_turn_is_unchanged(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $run = $this->startChatRun($agent, $chatId);
        $subject = InboxSubject::of($chatId);

        Event::fake([ChatAgentTurnShown::class, ChatAgentTextShown::class]);

        $started = new HookCalled(
            $run,
            $agent->actorId(),
            $subject,
            HookType::NativeStarted->value,
            'hook-1',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
            changesWhatShows: true,
        );

        Event::dispatch($started);

        Event::assertNotDispatched(ChatAgentTurnShown::class);
        Event::assertNotDispatched(ChatAgentTextShown::class);

        $opened = new HookCalled(
            $run,
            $agent->actorId(),
            $subject,
            HookType::NativeStarted->value,
            'hook-2',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
            changesWhatShows: true,
            changesTurn: true,
        );

        Event::dispatch($opened);

        Event::assertDispatchedTimes(ChatAgentTurnShown::class, 1);
        Event::assertDispatchedTimes(ChatAgentTextShown::class, 1);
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

    public function test_the_end_of_a_turn_brings_the_bar_first_and_it_says_not_that_the_agent_starts(): void
    {
        Queue::fake();

        $owner = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$owner, $agent])->id;
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($chatId, 'Did it pass?');
        $listeners = $this->get("/chats/{$chatId}")->viewData('page')['liveProps']['agentBar']['listeners'];
        $runId = $this->startChatRun($agent, $chatId);

        $this->asActor($agent, static fn () => $inboxes->read([$chatId], [$message->id => $message->version]));

        Event::fake([ChatAgentBarShown::class, ChatAgentTurnShown::class]);

        $this->dispatch(new EndDriverRunCommand($runId));

        [$bar, $turn] = [Event::dispatched(ChatAgentBarShown::class), Event::dispatched(ChatAgentTurnShown::class)];
        $shown = $bar->sole()[0];

        $this->assertNotSame(RestingStatus::Starting->label(), $shown->bar->restingLabel);
        $this->assertTrue($turn->sole()[0]->turn->isOver());
        $this->assertContains('.'.$shown->broadcastAs(), array_merge(...array_column($listeners, 'events')));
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
