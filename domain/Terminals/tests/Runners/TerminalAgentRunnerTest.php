<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WaitingNewsReader;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\RestingStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\ReadsProcessEnds;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalAgentRunner::class)]
final class TerminalAgentRunnerTest extends EngineTestCase
{
    private const string MARK = '0123456789abcdef0123456789abcdef';

    use CountsDatabaseQueries;
    use DispatchesLocalAgents;
    use ReadsOverview;
    use ReadsProcessEnds;

    /**
     * What the message says.
     */
    private const string WORDS = 'Hello';

    public function test_a_closed_chat_is_starting_while_a_machine_that_can_start_it_is_there(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertSame(RestingStatus::Offline, $this->restingOf($chat));

        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->assertSame(RestingStatus::Offline, $this->restingOf($chat));

        $this->app->make(MachinePresence::class)->note(self::MARK);

        $this->assertSame(RestingStatus::Starting, $this->restingOf($chat));
    }

    public function test_news_for_a_connected_terminal_shows_a_start_until_it_is_late_and_keeps_the_run(): void
    {
        $run = $this->startedChat();

        Queue::fake([StartWithNotice::class]);

        $this->dispatch(new StartWithNoticeCommand($run->actorId, HoldAgentNoticeData::new('plan:1', 'Go.')));
        $this->app->call([Queue::pushed(StartWithNotice::class)->sole(), 'handle']);

        $start = AgentStart::query()->forActorId($run->actorId)->sole();

        $this->assertSame([StartStep::StartDriver], $start->stepsThatAre(StartStepStatus::Running));

        $this->travel(AgentStart::MINUTES_TO_BEGIN + 1)->minutes();
        $this->app->call([new EndLateStarts(), 'handle']);

        $this->assertSame(AgentStartStatus::Failed, AgentStart::query()->forActorId($run->actorId)->sole()->status);
        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
    }

    public function test_a_closed_window_can_start_again_whoever_started_its_agent(): void
    {
        $owner = $this->actor();
        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );
        $chats = [];

        foreach (['a1b2c3' => null, 'd4e5f6' => $this->newActor()->actorId()] as $startCode => $startedBy) {
            $run = $this->dispatch(new RegisterTerminalSessionCommand(
                $project->id,
                TerminalAgentData::new("Grace {$startCode}", 'gpt-6-luna', 'low'),
                DriverRun::hashOf($startCode),
                new CodexAccountProvider(),
                CreateTerminalChatData::new($startCode, parentActorId: $startedBy),
            ));
            $chat = TerminalChat::query()->forRun($run->id)->sole();
            $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));
            $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
            $this->dispatch(new EndDriverRunCommand($run->id));

            $chats[] = $chat->agent_actor_id;
        }

        $runner = $this->domain(TerminalAgentRunner::class);

        $this->assertSame([true, true], array_map($runner->canRestartNow(...), $chats));
    }

    public function test_an_agent_without_a_window_starts_only_while_the_terminal_that_starts_it_is_connected(): void
    {
        $parent = $this->startedParent();
        $this->dispatchedBy($parent);
        $child = TerminalChat::query()->ofChildrenOf($parent->agent_actor_id)->sole();
        $this->dispatch(new EndDriverRunCommand($child->driver_run_id));
        $this->dispatch(new DisconnectTerminalChatCommand($child->id));
        $runner = $this->domain(TerminalAgentRunner::class);

        $this->assertTrue($runner->canRestartNow($child->agent_actor_id));

        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));

        $this->assertFalse($runner->canRestartNow($child->agent_actor_id));
    }

    public function test_the_statuses_of_a_list_read_the_terminal_chats_as_often_for_four_agents_as_for_one(): void
    {
        $one = $this->closedWantingChats(1);
        $queriesOfOne = count($this->queriesOn('terminal_chats', fn () => $this->statusesOf($one)));

        $four = $this->closedWantingChats(4);
        $queriesOfFour = count($this->queriesOn('terminal_chats', fn () => $this->statusesOf($four)));

        $this->assertSame($queriesOfOne, $queriesOfFour);
    }

    /**
     * Chats of closed terminals that each wait for a start, each of an agent of its own.
     *
     * @param  int  $count
     * @return list<TerminalChat>
     */
    private function closedWantingChats(int $count): array
    {
        $chats = [];

        foreach (range(1, $count) as $number) {
            $run = $this->startedChat("token-{$count}-{$number}", sprintf('%02x%02x%02x', $count, $number, 1));
            $chat = TerminalChat::query()->forRun($run->id)->sole();
            $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));
            $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
            $this->dispatch(new EndDriverRunCommand($run->id));
            $this->dispatch(new WantTerminalStartCommand($chat->id));

            $chats[] = $chat;
        }

        return $chats;
    }

    /**
     * Reads how the agents of the chats stand, as a list of agents does.
     *
     * @param  list<TerminalChat>  $chats
     */
    private function statusesOf(array $chats): void
    {
        $actorIds = array_map(static fn (TerminalChat $chat): string => $chat->agent_actor_id, $chats);
        $statuses = $this->app->make(AgentStatuses::class)->inInbox($chats[0]->inbox_id);

        $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors(...$actorIds), $statuses);
    }

    /**
     * How the agent of the chat stands while it runs no turn.
     */
    private function restingOf(TerminalChat $chat): RestingStatus
    {
        $statuses = $this->app->make(AgentStatuses::class)->inInbox($chat->inbox_id);
        $filters = AgentFilters::forActors($chat->agent_actor_id);

        return $this->domain(AgentsApi::class)->findMany($filters, $statuses)->sole()->resting();
    }

    public function test_a_message_to_a_terminal_agent_starts_no_turn_and_stays_one_waiting_message(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);

        Queue::fake([ReplyToMessage::class]);

        $message = $inboxes->send($chat->inbox_id, self::WORDS);

        Queue::assertNotPushed(ReplyToMessage::class);

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->app->make(ActorResolver::class)->actorOf($run->actorId);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $firstContext = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');
        $nextContext = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');
        $filters = MessageFilters::inInbox($chat->inbox_id)->unreadBy($agent);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [$message->id],
            $actual,
        );

        $this->assertSame(1, DriverRun::query()->count());
        $this->assertSame(1, substr_count($firstContext, self::WORDS));
        $this->assertStringNotContainsString(self::WORDS, $nextContext);
    }

    public function test_a_waiting_message_reaches_a_terminal_agent_with_the_prompt_that_wakes_it(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $message = $this->domain(InboxesApi::class)->send($chat->inbox_id, self::WORDS);

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => JournalPrompt::of(__('agents.prompts.message_waiting'))],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');

        $this->assertStringContainsString(self::WORDS, $context);
    }

    public function test_a_message_handed_to_a_terminal_agent_with_its_prompt_is_read_by_the_agent_afterwards(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($chat->inbox_id, self::WORDS);

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->app->make(ActorResolver::class)->actorOf($run->actorId);

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => JournalPrompt::of(__('agents.prompts.message_waiting'))],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->asActor(
            $agent,
            fn () => $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse(''),
        );

        $again = $this->asActor(
            $agent,
            fn () => $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse(''),
        );

        $this->assertStringContainsString(self::WORDS, $context);

        $filters = MessageFilters::inInbox($chat->inbox_id)->unreadBy($agent);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [],
            $actual,
        );

        $this->assertStringNotContainsString(self::WORDS, $again);
    }

    public function test_a_waiting_message_the_agent_has_read_already_is_not_handed_to_it_again(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($chat->inbox_id, self::WORDS);

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->app->make(ActorResolver::class)->actorOf($run->actorId);

        $this->asActor($agent, fn () => $inboxes->read([$chat->inbox_id], [$message->id => $message->version]));

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Go on.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');

        $this->assertStringNotContainsString(self::WORDS, $context);
    }

    public function test_a_message_a_turn_may_have_handed_over_is_not_handed_to_the_terminal_too(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);

        Queue::fake([DeliverMessage::class, ReplyToMessage::class]);

        $message = $inboxes->send($chat->inbox_id, self::WORDS);

        $observation = new DeliveryObservation("chat:{$chat->inbox_id}", [$message->id], TurnDeliveryStatus::Sending);

        $this->dispatch(new RecordTurnDeliveryCommand($run->actorId, $chat->inbox_id, $observation));

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Go on.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');

        $this->assertStringNotContainsString(self::WORDS, $context);
    }

    public function test_a_long_message_reaches_a_terminal_agent_as_its_start_with_how_to_read_the_rest(): void
    {
        $run = $this->startedChat();
        $inboxId = TerminalChat::query()->forAgent($run->actorId)->firstOrFail()->inbox_id;
        $message = $this->domain(InboxesApi::class)->send($inboxId, str_repeat('word ', 3_000));

        $this->app->call([new ReplyToMessage($run->actorId, $inboxId, $message->id), 'handle']);

        $held = ActorFrame::query()
            ->where('actor_id', $run->actorId)
            ->where('type', 'agents.held_notices')
            ->firstOrFail();

        $text = array_first($held->data['heldNotices'])['text'];

        $goesOn = __('agents.messages.text.goes_on', [
            'inbox' => $inboxId,
            'message' => $message->id,
        ]);

        $this->assertLessThan(8_000, mb_strlen($text));
        $this->assertStringContainsString($goesOn, $text);
    }

    public function test_notices_for_a_terminal_agent_start_no_program_and_reach_it_in_their_order(): void
    {
        $run = $this->startedChat();
        $inboxId = TerminalChat::query()->forAgent($run->actorId)->firstOrFail()->inbox_id;
        $notices = ['The build ended.', 'The tests ended.', 'A reaction came.'];

        Queue::fake([ReplyToNotice::class]);

        foreach ($notices as $notice) {
            $this->app->call([new DeliverNotice($run->actorId, $inboxId, $notice), 'handle']);
        }

        $held = ActorFrame::query()
            ->where('actor_id', $run->actorId)
            ->where('type', 'agents.held_notices')
            ->firstOrFail();

        Queue::assertNotPushed(ReplyToNotice::class);

        $this->assertSame($notices, array_column($held->data['heldNotices'], 'text'));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_message_reaches_an_agent_on_a_machine_while_another_agent_writes_in_its_folder(
        bool $isWithoutTerminal,
    ): void {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $storage = Project::query()->findOrFail($project->id)->getFolderStorage();
        $lock = CreateStorageLockData::new('Inga');

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $storage->id, $this->newActor()->actorId(), $lock),
        );

        $run = $this->dispatch(new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf('a-terminal-token'),
            new CodexAccountProvider(),
            CreateTerminalChatData::new('a1b2c3'),
        ));

        $chat = TerminalChat::query()->forAgent($run->actorId)->sole();

        if ($isWithoutTerminal) {
            $child = $this->dispatchedBy($chat);
            $chat = TerminalChat::query()->where('inbox_id', $child->inboxId)->sole();
        }

        $inboxes = $this->domain(InboxesApi::class);
        $before = $inboxes->findMessages(MessageFilters::inInbox($chat->inbox_id))->count();

        $this->journal->dispatched([
            fn () => $inboxes->send($chat->inbox_id, self::WORDS),
            fn () => $this->app->call([
                new DeliverNotice($chat->agent_actor_id, $chat->inbox_id, 'The build ended.'),
                'handle',
            ]),
        ], function () use ($inboxes, $chat, $before): void {
            $held = ActorFrame::query()
                ->where('actor_id', $chat->agent_actor_id)
                ->where('type', 'agents.held_notices')
                ->sole();

            $texts = implode("\n", array_column($held->data['heldNotices'], 'text'));

            $this->assertStringContainsString(self::WORDS, $texts);
            $this->assertStringContainsString('The build ended.', $texts);
            $this->assertCount($before + 1, $inboxes->findMessages(MessageFilters::inInbox($chat->inbox_id)));
        });
    }

    #[TestWith(['claude', false])]
    #[TestWith(['claude', true])]
    #[TestWith(['codex', false])]
    #[TestWith(['codex', true])]
    public function test_an_end_wakes_an_agent_on_a_machine_only_while_it_did_not_read_it(
        string $provider,
        bool $isWithoutTerminal,
    ): void {
        Queue::fake([DeliverNotice::class]);

        $chat = $this->chatOn($provider, $isWithoutTerminal);
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $run = $chat->driverRun->asResource();
        $news = $this->app->make(WaitingNewsReader::class);

        $first = $this->endedProcessIn($run, $agent);
        $second = $this->endedProcessIn($run, $agent);

        $this->deliverNotices();

        $this->assertSame(2, $this->heldEndsOf($agent));

        $this->readProcess($agent, $first);

        $this->assertSame(1, $this->heldEndsOf($agent));
        $this->assertTrue($news->read($agent->actorId()));

        $this->readProcess($agent, $second);

        $this->assertSame(0, $this->heldEndsOf($agent));

        // One that another agent started still has its brief to read.
        $this->assertSame($isWithoutTerminal, $news->read($agent->actorId()));
    }

    /**
     * How many ends of processes are held for the agent.
     */
    private function heldEndsOf(Actor $agent): int
    {
        $frames = ActorFrame::query()->forActor($agent->actorId())->forTypes(['agents.held_notices'])->get();
        $notices = array_merge(...$frames->map(static fn (ActorFrame $frame): array => $frame->data['heldNotices']));
        $texts = array_column($notices, 'text');

        return count(array_filter($texts, static fn (string $text): bool => str_contains($text, '"the tests"')));
    }

    /**
     * The chat of an agent of the provider on a machine: in a terminal, or started by another agent without one.
     */
    private function chatOn(string $provider, bool $isWithoutTerminal): TerminalChat
    {
        $isClaude = $provider === 'claude';

        if ($isWithoutTerminal) {
            $child = $isClaude
                ? $this->dispatchedBy($this->startedParent(), provider: new ClaudeAccountProvider(), model: 'haiku')
                : $this->dispatchedBy($this->startedParent());

            return TerminalChat::query()->where('inbox_id', $child->inboxId)->sole();
        }

        $run = $isClaude ? $this->startedClaudeChat() : $this->startedChat();

        return TerminalChat::query()->forAgent($run->actorId)->sole();
    }
}
