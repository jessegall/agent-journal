<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[Tests(TerminalAgentRunner::class)]
final class TerminalAgentRunnerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ReadsOverview;
    use StartsTerminalChats;

    /**
     * What the message says.
     */
    private const string WORDS = 'Hello';

    public function test_a_message_to_a_terminal_agent_starts_no_turn_and_stays_one_waiting_message(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', TerminalDriver::class, 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $command = new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($chat->inbox_id, self::WORDS);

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

        $data = TerminalAgentData::new('Grace', TerminalDriver::class, 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $command = new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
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

        $data = TerminalAgentData::new('Grace', TerminalDriver::class, 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $command = new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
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

        $data = TerminalAgentData::new('Grace', TerminalDriver::class, 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $command = new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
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

        $data = TerminalAgentData::new('Grace', TerminalDriver::class, 'gpt-6-luna', 'low');

        $chatData = CreateTerminalChatData::new('a1b2c3');
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $command = new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
            $chatData,
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);

        Queue::fake([ReplyToMessage::class]);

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

    public function test_a_version_published_to_a_terminal_agent_gives_it_only_what_changed_once(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $run = $this->startedChat();
        $agent = $this->app->make(ActorResolver::class)->actorOf($run->actorId);

        $this->app->call([new InstallAgentPublication($run->actorId, 1), 'handle']);

        $sessionCall = new HookCall(
            'SessionStart',
            ['source' => 'startup'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $toolCall = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($run->actorId, $sessionCall));
        $this->readOverviewAs($agent);

        $unchanged = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->dispatch(
            new CreateUserInstructionCommand(
                CreateUserInstructionData::new('Deploy', 'Deploy only from the main branch.'),
            ),
        );

        $this->dispatch(new PublishAgentFilesCommand([$run->actorId]));

        $this->app->call([new InstallAgentPublication($run->actorId, 2), 'handle']);

        $notice = 'Deploy only from the main branch.';
        $response = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall));
        $published = $response->context->getOrElse('');
        $again = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->assertStringNotContainsString($notice, $unchanged);
        $this->assertStringContainsString($notice, $published);
        $this->assertStringNotContainsString('=== processes ===', $published);
        $this->assertTrue($response->reason->isEmpty(), 'What changed counts as read.');
        $this->assertStringNotContainsString($notice, $again);

        $this->readOverviewAs($agent);

        $versionReads = $this->queriesOn(
            'agent_publications',
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($run->actorId, $toolCall)),
        );

        $this->assertCount(1, $versionReads);
    }
}
