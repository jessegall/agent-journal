<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\UsageData;
use App\Http\Live\RecordsChanged;
use App\Http\Menus\PageMenu;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\PageRouteRegistrar;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatAgentStatus;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Fixtures\NotesPanelDomain;
use Domain\Chat\Tests\Fixtures\NotesPanelPage;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\RestingStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\PageTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[PageTest(ChatShowPage::class)]
final class ChatShowPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDockItems;
    use SeedsInbox;
    use SeedsStarts;
    use SeedsToolCalls;
    use StartsBackgroundProcesses;

    public function test_messages_and_marks_show_in_the_order_they_happened(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->domain(InboxesApi::class)->send($chat->id, 'Fix it');

        $this->travel(1)->seconds();

        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reading');

        $this->dispatch(new CreateChatMarkCommand($chat->id, $data));
        $this->travel(1)->seconds();
        $this->domain(InboxesApi::class)->send($chat->id, 'Done');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.currentKey', $chat->id)
            ->where('entries.items.0.text', 'Fix it')
            ->where('entries.items.0.isByViewer', true)
            ->where('entries.items.0.author.name', 'Tester')
            ->where('entries.items.1.type', 'mark')
            ->where('entries.items.1.icon', ChatMarkType::Working->icon()->value)
            ->where('entries.items.2.text', 'Done')
            ->where('agentTurn.isWorking', false)
            ->where('agentTurn.stop', null));
    }

    public function test_the_header_offers_the_chats_menu_and_panels_and_no_project_without_an_agent(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'panel.tabs.0.href',
                fn (string $href): bool => str_starts_with($href, route('chats.show', $chat->id)),
            )
            ->where('layout.contextMenu.mark', str_ends_with(?, $chat->id))
            ->where('panel.tabs', fn ($panels): bool => collect($panels)->pluck('key')->intersect([
                'activity',
                'terminal',
            ])->count() === 0)
            ->where('agentBar.location', null)
            ->where('hasTopBar', false));
    }

    public function test_a_pinned_tab_stands_first_and_every_tab_carries_the_chats_menu(): void
    {
        $viewer = $this->actor();
        $first = $this->openInbox('First', [$viewer]);

        $this->travel(1)->seconds();

        $second = $this->openInbox('Second', [$viewer]);

        $this->dispatch(new PinChatCommand($second->id));

        $this->get("/chats/{$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $second->id)
            ->where('layout.tabs.0.isPinned', true)
            ->where('layout.tabs.1.key', $first->id)
            ->where('layout.tabs.1.isPinned', false)
            ->where('layout.tabs.1.contextMenu.mark', str_ends_with(?, $first->id)));
    }

    public function test_a_docked_task_shows_only_above_the_message_box_of_its_chat(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $secondChatId = $this->openInbox('Second', [$this->current()->actor()])
            ->id;

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.key', $item->id)
            ->where('dock.items.0.isPinned', false)
            ->where('dock.items.0.card.icon', Icon::Todos->value)
            ->where('dock.items.0.pin.method', 'post'));

        $this->get("/chats/{$secondChatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('dock.items', []),
        );
    }

    public function test_the_bar_offers_to_stop_the_agent_only_while_it_works(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $data = CreateChatMarkData::new(ChatMarkType::Activity, 'Saved');

        $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $working = $this->get("/chats/{$chat->id}");

        $this->dispatch(new EndDriverRunCommand($runId));

        $stopUrl = ChatStopData::ofRun(DriverRun::query()->findOrFail($runId)->asResource())->url;

        $working->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentTurn.isWorking', true)
            ->where('agentTurn.stop.url', $stopUrl));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentTurn.isWorking', false)
            ->where('agentTurn.stop', null));
    }

    public function test_a_run_sends_the_working_state_to_its_own_chat_without_reloading_the_bar(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $agent]);
        $other = $this->openInbox('Other', [$actor, $agent]);
        $here = $this->get(route('chats.show', $chat->id))->viewData('page')['liveProps'];
        $away = $this->get(route('chats.show', $other->id))->viewData('page')['liveProps'];

        Event::fake([ChatAgentTurnShown::class]);

        $run = $this->startChatRun($agent, $chat->id);
        $event = Event::dispatched(ChatAgentTurnShown::class)->first()[0];
        $signal = '.'.$event->broadcastAs();

        $this->assertContains($signal, $here['agentTurn']['listeners'][0]['events']);
        $this->assertNotContains($signal, $away['agentTurn']['listeners'][0]['events']);
        $this->assertNotContains($signal, $here['agentBar']['listeners'][0]['events']);
        $this->assertSame([$actor->actorId()], $event->viewerIds);

        $button = ChatStopData::ofRun(DriverRun::query()->findOrFail($run)->asResource());

        $sent = $event->broadcastWith()['__inertia']['props']['agentTurn'];

        $this->assertTrue($sent['isWorking']);
        $this->assertEquals($button->toArray(), $sent['stop']);

        $this->dispatch(new EndDriverRunCommand($run));

        $end = Event::dispatched(ChatAgentTurnShown::class)->last()[0];

        $this->assertSame($signal, '.'.$end->broadcastAs());
        $this->assertEquals(ChatAgentTurnData::none(), $end->turn);
    }

    public function test_a_new_message_invalidates_the_entries_of_its_chat_and_arrives_on_that_read(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);
        $uri = route('chats.show', $chat->id);
        $page = $this->get($uri)->viewData('page');
        $listeners = $page['liveProps']['newestEntries']['listeners'][0]['events'];
        $subject = InboxSubject::of($chat->id);

        Event::fake([RecordsChanged::class]);

        $inboxes->send($chat->id, 'A new message');

        $this->assertContains(".MessageEvent@{$subject}", $listeners);

        $viewerId = $viewer->actorId();
        $group = "MessageEvent@{$subject}";

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $event): bool => $event->group === $group
                && in_array($viewerId, $event->userIds, true),
        );

        $this->get($uri)->assertInertia(static fn (AssertableInertia $page) => $page->reloadOnly(
            'newestEntries',
            static fn (AssertableInertia $read) => $read->where('newestEntries.items.0.text', 'A new message'),
        ));
    }

    public function test_a_first_start_shows_its_steps_and_the_bar_what_it_is_at(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $chatId = $this->startOf($agent)->inbox_id;

        $this->travel(90)->seconds();

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentStarts.starts.0.name', 'Ada')
            ->where('agentStarts.starts.0.secondsRunning', 90)
            ->where('agentStarts.starts.0.steps.0.status', 'running')
            ->where('agentStarts.starts.0.steps.0.secondsRunning', 90)
            ->where('agentStarts.starts.0.steps.1.status', 'waiting')
            ->where('agentBar.restingLabel', RestingStatus::Starting->label())
            ->where('agentBar.isStarting', true)
            ->where('agentBar.startLine', __('agents.starts.doing.container')));

        $this->startFor($agent, $chatId, StartObservation::finished());

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentStarts', null)
            ->where('agentBar.isStarting', false)
            ->where('agentBar.startLine', null));
    }

    public function test_the_bar_says_nothing_beside_starting_while_only_the_program_starts(): void
    {
        $agent = $this->agentStartingAt(StartStep::StartDriver, $this->actor());

        $this->get("/chats/{$this->startOf($agent)->inbox_id}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('agentBar.restingLabel', RestingStatus::Starting->label())
                ->where('agentBar.isStarting', true)
                ->where('agentBar.startLine', null),
        );
    }

    public function test_a_later_start_stands_only_in_the_bar_until_it_fails(): void
    {
        $agent = $this->agentStartingAt(StartStep::StartDriver, $this->actor());
        $chatId = $this->startOf($agent)->inbox_id;

        $this->startFor($agent, $chatId, StartObservation::finished());
        $this->startFor($agent, $chatId, StartObservation::running([StartStep::MakeContainer]));

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentStarts', null)
            ->where('agentBar.startLine', __('agents.starts.doing.container')));

        $failure = new StartFailureData('No room.');

        $this->startFor($agent, $chatId, StartObservation::failed($failure, [StartStep::MakeContainer]));

        $older = new DeliveryObservation('earlier', ['message-1'], TurnDeliveryStatus::Waiting);

        $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $chatId, $older));

        $this->travel(1)->second();

        $newer = new DeliveryObservation('later', ['message-2'], TurnDeliveryStatus::Waiting);
        $delivery = $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $chatId, $newer));

        $retryUrl = ReaderActionAddress::of(ResumeTurnDeliveryCommand::class, $delivery->id, [
            'version' => $delivery->version,
        ]);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentStarts.starts.0.failure.reason', 'No room.')
            ->where('agentStarts.starts.0.failure.actions.0.href', $retryUrl)
            ->where('agentBar.restingLabel', RestingStatus::Waiting->label()));
    }

    public function test_the_banner_keeps_finished_starts_only_if_they_overlap_an_open_start(): void
    {
        $viewer = $this->actor();
        $old = $this->agentActor();
        $open = $this->agentActor();
        $recent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$viewer, $old, $open, $recent]);
        $starting = StartObservation::running([StartStep::StartDriver], StartCause::First);

        $this->startFor($old, $chat->id, $starting);
        $this->startFor($old, $chat->id, StartObservation::finished());

        $this->travel(2)->seconds();

        $this->startFor($open, $chat->id, $starting);
        $this->startFor($recent, $chat->id, $starting);
        $this->startFor($recent, $chat->id, StartObservation::finished());

        $openId = $this->startOf($open)->id;
        $recentId = $this->startOf($recent)->id;

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentStarts.starts', 2)
            ->where('agentStarts.starts.0.id', $openId)
            ->where('agentStarts.starts.1.id', $recentId));
    }

    public function test_the_bar_says_that_a_stop_was_requested(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentTurn.stop.isRequested', false),
        );

        $this->dispatch(new StopDriverRunCommand($runId));

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentTurn.stop.isRequested', true),
        );
    }

    public function test_the_bar_shows_what_the_agent_waits_for_until_the_wait_ends(): void
    {
        Queue::fake([DeliverNotice::class]);

        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $processId = $this->backgroundProcessOf($participant, $chat->id, 'the test suite', 'npm test');

        $this->asActor(
            $participant,
            fn (): mixed => $this->dispatch(new AwaitProcessCommand($processId, Some::create($chat->id))),
        );

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentBar.waitingFor', 'the test suite'),
        );

        $this->finishProcess($processId, 0);

        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new ListenHookCommand($participant->actorId(), $call));

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentBar.waitingFor', null),
        );
    }

    public function test_the_bar_reads_how_the_agent_stands_once(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $this->get("/chats/{$chat->id}")->assertInertia(function (AssertableInertia $page): void {
            DB::flushQueryLog();

            DB::enableQueryLog();

            $page->reloadOnly(
                'agentBar',
                static fn (AssertableInertia $bar) => $bar->has('agentBar.agent.settings', 2)->etc(),
            );

            DB::disableQueryLog();

            $frameReads = array_filter(
                DB::getQueryLog(),
                static fn (array $query): bool => str_contains($query['query'], 'from "actor_frames"'),
            );

            $this->assertCount(1, $frameReads);
        });
    }

    public function test_the_bar_shows_an_agent_offline_until_it_gives_a_sign(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $offline = $this->get("/chats/{$chat->id}");

        $this->dispatch(new RecordActorPresenceCommand($participant->actorId()));

        $offline->assertInertia(fn (AssertableInertia $page) => $page->where('agentBar.restingLabel', 'Offline'));

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentBar.restingLabel', 'Idle'),
        );
    }

    public function test_a_local_agent_shows_a_laptop_in_the_tab_and_local_in_its_menu_line_and_online_marks_the_tab(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.agent.status', ChatAgentStatus::Offline->value)
            ->where('agentBar.agent.line', __('chat.agent_bar.local_line', [
                'driver' => new ClaudeAccountProvider()->label(),
                'model' => Claude\Model::Haiku->label(),
            ])));

        $terminal = new CreateDriverRunCommand(
            $participant->actorId(),
            $chat->id,
            DriverRun::hashOf('terminal'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );

        $run = $this->dispatch($terminal);

        $this->travel(2)->hours();

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.agent.status', ChatAgentStatus::Idle->value));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.agent.status', ChatAgentStatus::Offline->value));

        $this->startChatRun($participant, $chat->id);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.agent.status', ChatAgentStatus::Working->value));
    }

    public function test_a_container_agent_has_the_same_presence_in_its_list_tab_and_bar(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);
        $actorId = $participant->actorId();

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->assertPresenceOf($chat->id, ChatAgentStatus::Idle);

        $this->dispatch(new MarkActorOfflineCommand($actorId));
        $this->assertPresenceOf($chat->id, ChatAgentStatus::Offline);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->assertPresenceOf($chat->id, ChatAgentStatus::Idle);
    }

    /**
     * The chat list, tab and bar all show the agent's current presence.
     */
    private function assertPresenceOf(string $chatId, ChatAgentStatus $status): void
    {
        $label = $status->label();

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.agent.status', $status->value));
        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.agent.status', $status->value)
            ->where('layout.tabs.0.displayStatus', $status->value)
            ->where('agentBar.restingLabel', $label));
    }

    public function test_the_bar_says_the_agent_is_starting_while_your_message_waits_for_its_turn(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $message = $inboxes->send($chat->id, 'Run the tests');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentBar.restingLabel', __('agents.resting_status.starting'))
            ->where('agentBar.isOffline', false));

        $this->asActor($participant, fn () => $inboxes->read([$chat->id], [$message->id => $message->version]));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentBar.restingLabel', __('agents.resting_status.offline'))
            ->where('agentBar.isOffline', true));
    }

    public function test_your_message_is_read_once_every_different_member_reads_it(): void
    {
        $actor = $this->actor();
        $different = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$actor, $different]);
        $message = $inboxes->send($chat->id, 'Hello');
        $unread = $this->get("/chats/{$chat->id}");

        $this->asActor(
            $different,
            fn () => $inboxes->read([$chat->id], [$message->id => $message->version]),
        );

        $unread->assertInertia(
            fn (AssertableInertia $page) => $page->where('entries.items.0.delivery.state', 'delivered'),
        );

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('entries.items.0.delivery.state', 'read'),
        );
    }

    public function test_the_agent_menu_offers_its_providers_models_and_efforts(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->heldAccount(new ClaudeAccountProvider(), 'Main'),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $modelCount = count(new ClaudeAccountProvider()->models());

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentBar.agent.settings', 2)
            ->has('agentBar.agent.choices.accounts', 1)
            ->has('agentBar.agent.choices.accounts.0.models', $modelCount)
            ->where('agentBar.agent.choices.model', 'haiku')
            ->where('agentBar.agent.choices.effort', 'low')
            ->where('agentBar.agent.choices.saveHref', route('chats.agent.update', $chat->id)));
    }

    public function test_the_tabs_reload_for_what_changes_one_of_them_and_not_for_the_messages_of_the_open_chat(): void
    {
        $actor = $this->actor();
        $open = $this->openInbox('Open', [$actor]);
        $beside = $this->openInbox('Beside', [$actor]);

        $page = $this->get("/chats/{$open->id}")->viewData('page');
        $events = array_merge(...array_column($page['liveProps']['layout']['listeners'], 'events'));

        foreach ([$open, $beside] as $chat) {
            $place = RecordReference::to(Inbox::class, $chat->id)->toText();

            foreach (['InboxEvent', 'DockItemEvent', 'DriverRunStateEvent', 'ChatPreferenceEvent'] as $group) {
                $this->assertContains(".{$group}@{$place}", $events);
            }
        }

        $this->assertContains(".MessageCountEvent@inbox:{$beside->id}", $events);
        $this->assertNotContains(".MessageCountEvent@inbox:{$open->id}", $events);
        $this->assertStringNotContainsString('.MessageEvent', implode(' ', $events));
        $this->assertStringNotContainsString('.DriverRunShownEvent', implode(' ', $events));
    }

    public function test_the_conversation_reloads_when_a_message_or_mark_of_its_own_chat_changes_and_on_no_process(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['newestEntries'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->assertStringContainsString(".MessageEvent@{$place}\"", $listeners);
        $this->assertStringContainsString(".ChatEvent@{$place}\"", $listeners);
        $this->assertStringNotContainsString('.ProcessEvent', $listeners);
        $this->assertStringNotContainsString('.MessageEvent"', $listeners);
    }

    public function test_the_agents_menu_reloads_on_the_agents_of_its_chat_and_on_no_user_turn_mark_or_work(): void
    {
        $actor = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$actor, $agent]);
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['agentMenu'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->assertStringContainsString(".InboxEvent@{$place}\"", $listeners);
        $this->assertStringContainsString(".AgentChangeEvent@actor:{$agent->actorId()}\"", $listeners);
        $this->assertStringNotContainsString(".AgentChangeEvent@actor:{$actor->actorId()}", $listeners);
        $this->assertStringNotContainsString('.AgentEvent', $listeners);
        $this->assertStringNotContainsString('.DriverRunShownEvent', $listeners);
        $this->assertStringNotContainsString('.ChatEvent', $listeners);
    }

    public function test_pins_with_no_record_reload_when_a_message_s_words_change_and_not_on_other_changes(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['pins'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.MessageContentEvent', $listeners);
        $this->assertStringContainsString('.ChatPinEvent', $listeners);
        $this->assertStringNotContainsString('.MessageEvent"', $listeners);
        $this->assertStringNotContainsString('.ProcessEvent', $listeners);
        $this->assertStringNotContainsString('.TaskEvent', $listeners);
    }

    public function test_an_empty_dock_reloads_when_a_card_is_docked_and_not_on_every_record_change(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['dock'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.DockItemEvent', $listeners);
        $this->assertStringNotContainsString('.ProcessEvent', $listeners);
        $this->assertStringNotContainsString('.TaskEvent', $listeners);
    }

    public function test_someone_removed_from_a_chat_no_longer_reads_it_at_its_address(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer, $this->newActor()]);

        $inboxes->send($chat->id, 'Hello');

        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $viewer->actorId()));

        $this->withExceptionHandling()->get("/chats/{$chat->id}")->assertNotFound();
    }

    public function test_the_newest_entries_come_only_when_they_are_read_again(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$actor]);
        $message = $inboxes->send($chat->id, 'Hello');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('newestEntries', null)
            ->reloadOnly('newestEntries', fn (AssertableInertia $reload) => $reload
                ->where('newestEntries.items.0.id', $message->id)));
    }

    public function test_the_agents_activity_starts_empty_and_comes_with_its_broadcasts_instead_of_a_reload(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');

        $this->assertArrayNotHasKey('agentActivity', $page['liveProps'] ?? []);
        $this->assertSame([], $page['props']['agentActivity']);
    }

    public function test_a_page_that_opens_while_the_agent_writes_shows_the_text_so_far_until_its_turn_ends(): void
    {
        $actor = $this->actor();
        $agent = $this->newActor();
        $chat = $this->openInbox('Talk', [$actor, $agent]);
        $runId = $this->startChatRun($agent, $chat->id);
        $origin = new RunOrigin($runId, $agent->actorId(), InboxSubject::of($chat->id));

        $this->app->make(AgentTextFeed::class)
            ->receive($origin, new TurnTextPiece(DriverTextType::Reply, 1, 1, 'It works'));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentText.blocks.0.html', static fn (string $html): bool => trim($html) === '<p>It works</p>')
            ->where('agentText.thought', null));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('agentText', null),
        );
    }

    public function test_the_activity_shows_safe_words_in_the_chat_of_the_run_and_nothing_in_another_chat_of_the_agent(): void
    {
        $secret = 'sk-secret-5521-never-shown';
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $secondChat = $this->openInbox('Other talk', [$actor, $participant]);

        $runId = $this->startChatRun($participant, $chat->id);

        $this->useTool($runId, 'Read', ToolType::Read, $secret);

        $shown = $this->get("/chats/{$chat->id}")->viewData('page')['props']['agentActivity'];
        $elsewhere = $this->get("/chats/{$secondChat->id}")->viewData('page')['props']['agentActivity'];

        $this->assertSame($this->app->make(ToolLabelReader::class)->labelOf('Read'), $shown[0]['title']);
        $this->assertStringNotContainsString($secret, json_encode($shown, JSON_THROW_ON_ERROR));
        $this->assertSame([], $elsewhere);
    }

    public function test_the_tabs_keep_their_order_when_a_chat_is_opened_or_written_in_and_a_new_chat_goes_last(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $this->openInbox('First', [$actor]);

        $this->travel(1)->seconds();

        $second = $this->openInbox('Second', [$actor]);

        $this->travel(1)->seconds();

        $third = $this->openInbox('Third', [$actor]);

        $this->travel(1)->seconds();

        $inboxes->open($first->id);

        $inboxes->send($second->id, 'Hello');

        $this->get("/chats/{$second->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $first->id)
            ->where('layout.tabs.1.key', $second->id)
            ->where('layout.tabs.2.key', $third->id)
            ->has('panel.tabs', $this->panelTabCount())
            ->where('layout.tabs.1.openedRank', 0));

        $this->travel(1)->seconds();

        $fourth = $this->openInbox('Fourth', [$actor]);

        $this->get("/chats/{$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $first->id)
            ->where('layout.tabs.3.key', $fourth->id));
    }

    public function test_a_moved_tab_stays_where_the_viewer_dropped_it_after_a_reload(): void
    {
        $actor = $this->actor();
        $first = $this->openInbox('First', [$actor]);

        $this->travel(1)->seconds();

        $second = $this->openInbox('Second', [$actor]);

        $this->travel(1)->seconds();

        $third = $this->openInbox('Third', [$actor]);

        $this->post(route('chats.move', $third->id), [
            'after' => null,
            'before' => $first->id,
        ])->assertRedirect();

        $this->post("/chats/{$second->id}/open");

        $this->get("/chats/{$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $third->id)
            ->where('layout.tabs.0.moveUrl', route('chats.move', $third->id))
            ->where('layout.tabs.1.key', $first->id)
            ->where('layout.tabs.2.key', $second->id));
    }

    public function test_every_open_chat_has_a_tab_however_many_are_open(): void
    {
        $viewer = $this->actor();
        $oldest = $this->openInbox('Oldest', [$viewer]);
        $newest = $oldest;

        foreach (range(1, 12) as $number) {
            $this->travel(1)->seconds();

            $newest = $this->openInbox("Chat {$number}", [$viewer]);
        }

        $this->get("/chats/{$oldest->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('layout.tabs', 13)
            ->where('layout.tabs.0.key', $oldest->id));

        $this->travel(1)->seconds();

        $this->post("/chats/{$oldest->id}/open");

        $this->get("/chats/{$newest->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('layout.tabs', 13)
            ->where('layout.tabs.0.key', $oldest->id)
            ->where('layout.tabs.12.key', $newest->id));
    }

    public function test_a_closed_chat_that_is_opened_has_its_tab(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $kept = $this->openInbox('Kept', [$viewer]);
        $closed = $this->openInbox('Closed', [$viewer]);

        $inboxes->hide($closed->id);

        $this->get("/chats/{$closed->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('layout.tabs', 2)
            ->where('layout.tabs.0.key', $kept->id)
            ->where('layout.tabs.1.key', $closed->id));
    }

    public function test_a_chat_whose_tab_the_viewer_closed_leaves_the_tabs(): void
    {
        $viewer = $this->actor();
        $kept = $this->openInbox('Kept', [$viewer]);
        $closed = $this->openInbox('Closed', [$viewer]);

        $this->domain(InboxesApi::class)->hide($closed->id);

        $this->get("/chats/{$kept->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('layout.tabs', 1)
            ->where('layout.tabs.0.key', $kept->id)
            ->where(
                'layout.tabs.0.closeUrl',
                ReaderActionAddress::of(HideInboxCommand::class, $kept->id, ReaderActionAddress::QUIET),
            ));
    }

    public function test_a_tool_mark_reads_in_the_words_of_its_owner(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        foreach (['mcp__journal__memories_create', 'mcp__journal__search', 'Bash', 'Frobnicate'] as $tool) {
            $data = CreateChatMarkData::new(ChatMarkType::Using, $tool);

            $this->dispatch(new CreateChatMarkCommand($chat->id, $data));
        }

        $labels = $this->domain(ToolLabelReader::class);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', __('memory.mark.saved'))
            ->where('entries.items.1.text', __('chat.action_marks.journal'))
            ->where('entries.items.2.text', $labels->labelOf('Bash'))
            ->where('entries.items.3.text', __('chat.mark_summary.unknown_tool')));
    }

    public function test_a_shell_calls_mark_leaves_its_segments_to_its_dialog_and_out_of_the_list(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $segments = [
            WrappedSegmentData::from([
                'id' => '01JSEGMENTAAAAAAAAAAAAAAAA',
                'text' => 'npm ci',
            ]),
        ];

        $workChat = $this->openInbox('Work', [$actor]);
        $runId = $this->startChatRun($actor, $workChat->id);
        $toolCallId = $this->useTool($runId, 'Bash', ToolType::Other);

        $this->dispatch(new RecordShellSegmentsCommand($actor->actorId(), $toolCallId, $segments));

        $this->dispatch(
            new CreateChatMarkCommand(
                $chat->id,
                CreateChatMarkData::new(ChatMarkType::Using, 'Bash'),
                new Some($runId),
                new Some($toolCallId),
            ),
        );

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items.0')
            ->missing('entries.items.0.segments')
            ->missing('entries.items.0.snapshot')
            ->missing('dialog'));
    }

    public function test_a_mark_opens_only_when_its_dialog_reads_it_and_a_mark_that_is_gone_is_not_found(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $data = CreateChatMarkData::new(ChatMarkType::Using, 'Bash');
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);

        $this->assertDialog("/chats/{$chat->id}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.id', $mark->id)
            ->where('dialog.component', null));

        $missing = DialogReferenceData::forRecord(MarkDialog::class, Str::ulid()->toString());

        $this->assertThrows(
            fn () => $this->assertDialog("/chats/{$chat->id}", $missing, fn (AssertableInertia $read) => $read),
            NotFoundHttpException::class,
        );
    }

    public function test_the_mark_of_a_web_search_opens_with_the_pages_it_found(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->workInRun($actor, $chat->id)->id;

        $response = ['results' => [['content' => [[
            'title' => 'Vite 8',
            'url' => 'https://vite.dev/blog',
        ]]]]];

        $this->finishTool($runId, 'toolu_1', ['query' => 'Vite news'], $response, 'WebSearch', ToolType::Web);

        $mark = ChatMark::query()->inInbox($chat->id)->firstOrFail();
        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);

        $this->assertTrue($mark->foundSearch()->isEmpty());

        $this->assertDialog("/chats/{$chat->id}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.webPages.0.title', 'Vite 8')
            ->where('dialog.webPages.0.site', 'vite.dev'));
    }

    public function test_the_mark_of_a_tool_opens_with_what_it_was_given_and_answered_also_when_many_came_after(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->workInRun($actor, $chat->id)->id;
        $tool = 'mcp__journal__shell_classifications_create';

        $this->finishTool(
            $runId,
            'toolu_1',
            ['segment' => 'cut -c1-140'],
            ['shape' => 'cut'],
            $tool,
            ToolType::Journal,
        );

        $mark = ChatMark::query()->inInbox($chat->id)->firstOrFail();

        $this->addCopies($this->useTool($runId, $tool, ToolType::Journal), 50);

        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);

        $this->assertDialog("/chats/{$chat->id}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.input', str_contains(?, 'cut -c1-140'))
            ->where('dialog.output', str_contains(?, 'shape')));
    }

    public function test_a_tab_counts_the_messages_the_viewer_has_not_read(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$different, $viewer]);

        $this->asActor($different, fn () => $inboxes->send($chat->id, 'One'));
        $this->asActor($different, fn () => $inboxes->send($chat->id, 'Two'));

        $inboxes->send($chat->id, 'Mine');

        $this->travel(1)->seconds();

        $quiet = $this->openInbox('Quiet', [$viewer]);

        $this->get("/chats/{$quiet->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $chat->id)
            ->where('layout.tabs.0.count', 2)
            ->where('layout.tabs.1.count', 0));
    }

    public function test_the_chat_alone_opens_no_panel_and_offers_each_panel_at_its_address(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $chatHref = route('chats.show', ['inbox' => $chat->id]);

        $this->get($chatHref)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openPanel', null)
            ->where('panel.closeHref', $chatHref)
            ->has('panel.tabs', $this->panelTabCount())
            ->where('panel.tabs.0.href', route('chats.documents', ['inbox' => $chat->id]))
            ->where('panel.tabs', fn ($tabs): bool => collect($tabs)->pluck('key')->all() === [
                'documents',
                'tasks',
                'plans',
                'questions',
                'file-edits',
            ])
            ->where('cards', fn ($cards): bool => collect($cards)->pluck('key')->all() === [
                'subagents',
                'automations',
                'integrations',
                'settings',
            ])
            ->missing('items'));
    }

    public function test_a_panel_another_domain_registers_opens_at_its_address_among_the_panels(): void
    {
        $this->runDomain(NotesPanelDomain::class);

        $pages = $this->domain(Journal::class)->pages()->ownedBy([NotesPanelDomain::class]);

        $this->domain(PageRouteRegistrar::class)->register($pages);

        Route::getRoutes()->refreshNameLookups();

        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');

        $notesHref = route(ChildScreen::of(NotesPanelPage::class)->route, ['inbox' => $chat->id]);

        $this->get($notesHref)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('panel.openKey', ChildScreen::of(NotesPanelPage::class)->key)
            ->where('panel.tabs.0.key', ChildScreen::of(NotesPanelPage::class)->key)
            ->where('panel.tabs.0.href', $notesHref)
            ->where('items.0.text', 'ls'));
    }

    public function test_a_chat_shown_alone_sends_its_closed_panel_with_the_first_tab_to_open(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->get(route('chats.show', $chat->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('panel.openKey')
            ->where('panel.tabs.0.href', route('chats.documents', ['inbox' => $chat->id])));
    }

    public function test_a_chat_with_an_agent_offers_its_panels_as_tabs_and_in_the_page_menu(): void
    {
        $chat = $this->chatWithAgentOn(StreamJsonDriver::class)['chat'];
        $activityHref = route('chats.activity', ['inbox' => $chat]);
        $address = route('chats.show', $chat, false);
        $mark = 'page/'.rawurlencode($address);

        $this->get(route('chats.show', $chat))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentMenu.agent.name', 'Ada')
            ->where('agentMenu.label', __('chat.agent_bar.menu_label'))
            ->missing('agentMenu.panels')
            ->has('panel.tabs', $this->panelTabCount())
            ->missing('panel.heading'));

        $this->get(
            "{$address}?menuTarget={$mark}&menuOpening=first",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.key', PageMenu::KEY)
                ->where('menuReply.menu.groups.0.key', 'panels')
                ->has('menuReply.menu.groups.0.items', $this->panelTabCount())
                ->where('menuReply.menu.groups.0.items.4.label', ChildScreen::of(ChatFileEditsPage::class)->label())
                ->where('menuReply.menu.groups.1.key', 'cards')
                ->where('menuReply.menu.groups.1.items.0.label', ChildPlace::of(StartedAgentsCard::class)->label())));

        $this->get($activityHref)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatActivityPage::class)->key)
            ->where('panel.heading', ChildScreen::of(ChatActivityPage::class)->label())
            ->has('panel.tabs', $this->panelTabCount()));
    }

    public function test_a_chat_without_an_agent_keeps_its_panels_as_tabs_and_has_no_agents_menu(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->get(route('chats.show', $chat->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentMenu', null)
            ->has('panel.tabs', $this->panelTabCount()));
    }

    public function test_a_chat_whose_agents_driver_needs_a_run_says_it_is_offline_until_a_run_is_active(): void
    {
        $terminalChat = $this->chatWithAgentOn(TerminalDriver::class);

        $headlessChat = $this->chatWithAgentOn(
            StreamJsonDriver::class,
            $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
        );

        $notice = __('terminals.chat_notice.offline');

        $command = __('terminals.chat_notice.command', ['chat' => $terminalChat['chat']]);

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.notice.text', $notice)
                ->where('layout.notice.command', $command));

        $runId = $this->startChatRun($terminalChat['agent'], $terminalChat['chat']);

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice', null));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice.text', $notice));

        $this->get("/chats/{$headlessChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice', null));
    }

    public function test_the_agent_menu_shows_how_full_its_agents_context_is_once_its_run_reports_it(): void
    {
        $chat = $this->chatWithAgentOn(StreamJsonDriver::class);

        $this->get("/chats/{$chat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('agentUsage', null));

        $runId = $this->startChatRun($chat['agent'], $chat['chat']);

        $call = new HookCall(
            'PreToolUse',
            ['journal_context_percent' => 42],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->get("/chats/{$chat['chat']}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentUsage.context.percent', 42)
            ->where('agentUsage.context.label', UsageData::ofContext(42)->label));
    }

    public function test_a_chat_offers_the_model_and_effort_of_its_agent_also_when_that_runs_in_a_terminal(): void
    {
        $terminalChat = $this->chatWithAgentOn(TerminalDriver::class);

        $headlessChat = $this->chatWithAgentOn(
            StreamJsonDriver::class,
            $this->heldAccount(new ClaudeAccountProvider(), 'Main'),
        );

        $this->get("/chats/{$terminalChat['chat']}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentBar.agent.settings', 1)
            ->where('agentBar.agent.settings.0.title', __('chat.agent_compaction.title'))
            ->where('agentBar.agent.settings.0.choices.0.isCurrent', true)
            ->has('agentBar.agent.choices.accounts', 1)
            ->where('agentBar.agent.settingsNote', null));

        $this->get("/chats/{$headlessChat['chat']}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentBar.agent.choices.accounts')
            ->where('agentBar.agent.settingsNote', null));
    }

    /**
     * A chat of the signed-in actor with an agent on the driver, and the agent's actor.
     *
     * @param  class-string<Driver>  $driver
     * @param  Option|string|null  $accountId
     * @return array{chat: string, agent: Actor}
     */
    private function chatWithAgentOn(string $driver, Option|string|null $accountId = null): array
    {
        $orCall = Option::ensure($accountId)->getOrCall($this->accountId(...));

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $orCall,
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $members = [$this->current()->acting()->getOrCall($this->actor(...)), $participant];

        $chat = $this->openInbox('Talk', $members);

        return [
            'chat' => $chat->id,
            'agent' => $participant,
        ];
    }

    /**
     * How many tabs the enabled domains give the chat's panel.
     */
    private function panelTabCount(): int
    {
        return count($this->domain(ChildScreenRegistry::class)->tabsOf(ChatPanelPageLayout::class, ['inbox' => 'any']));
    }

    /**
     * Adds this many copies of the call, each after the one before it.
     */
    #[WritesRecords('a long turn, which is only read and takes seconds to run call by call')]
    private function addCopies(string $callId, int $count): void
    {
        $call = (array) DB::table('driver_run_hook_calls')->find($callId);
        $copies = [];

        for ($made = 1; $made <= $count; $made++) {
            $copies[] = [
                ...$call,
                'id' => (string) Str::ulid(),
                'number' => $call['number'] + $made,
            ];
        }

        DB::table('driver_run_hook_calls')->insert($copies);
    }
}
