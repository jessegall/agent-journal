<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;

#[Tests(TerminalAgentRunner::class)]
final class TerminalAgentRunnerTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_message_to_a_terminal_agent_starts_no_turn_and_stays_one_waiting_message(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(name: 'Journal', folder: new Some('/projects/journal'));

        $data = TerminalAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $chatData = CreateTerminalChatData::from(['startCode' => 'a1b2c3']);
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
        $message = $inboxes->createMessage($chat->inbox_id, body: 'Hello');

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);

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

        $this->assertSame([$message->id], $inboxes->unreadMessageIdsOf($chat->inbox_id, $agent));
        $this->assertSame(1, DriverRun::query()->count());
        $this->assertSame(1, substr_count($firstContext, $message->body));
        $this->assertStringNotContainsString($message->body, $nextContext);
    }

    public function test_a_waiting_message_reaches_a_terminal_agent_with_the_prompt_that_wakes_it(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(name: 'Journal', folder: new Some('/projects/journal'));

        $data = TerminalAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $chatData = CreateTerminalChatData::from(['startCode' => 'a1b2c3']);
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
        $message = $this->domain(InboxesApi::class)->createMessage($chat->inbox_id, body: 'Hello');

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $call = new HookCall(
            'UserPromptSubmit',
            [
                'prompt' => JournalPrompt::of(__('agents.states.held_notices.wake')),
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');

        $this->assertStringContainsString($message->body, $context);
    }

    public function test_a_message_handed_to_a_terminal_agent_with_its_prompt_is_read_by_the_agent_afterwards(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(name: 'Journal', folder: new Some('/projects/journal'));

        $data = TerminalAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $chatData = CreateTerminalChatData::from(['startCode' => 'a1b2c3']);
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
        $message = $inboxes->createMessage($chat->inbox_id, body: 'Hello');

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);

        $call = new HookCall(
            'UserPromptSubmit',
            [
                'prompt' => JournalPrompt::of(__('agents.states.held_notices.wake')),
            ],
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

        $this->assertStringContainsString($message->body, $context);
        $this->assertSame([], $inboxes->unreadMessageIdsOf($chat->inbox_id, $agent));
        $this->assertStringNotContainsString($message->body, $again);
    }

    public function test_a_waiting_message_the_agent_has_read_already_is_not_handed_to_it_again(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(name: 'Journal', folder: new Some('/projects/journal'));

        $data = TerminalAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $chatData = CreateTerminalChatData::from(['startCode' => 'a1b2c3']);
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
        $message = $inboxes->createMessage($chat->inbox_id, body: 'Hello');

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);

        $this->asActor($agent, fn () => $inboxes->readMessages($chat->inbox_id, [$message->id]));

        $call = new HookCall(
            'UserPromptSubmit',
            [
                'prompt' => 'Go on.',
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');

        $this->assertStringNotContainsString($message->body, $context);
    }

    public function test_a_terminal_agent_is_given_the_journals_text_when_its_session_starts(): void
    {
        $run = $this->startedChat();

        $call = new HookCall(
            'SessionStart',
            [
                'source' => 'startup',
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $context = $this->dispatch(new ListenHookCommand($run->actorId, $call))->context->getOrElse('');
        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);
        $journalText = $this->app->make(InstructionComposer::class)->textFor($agent);

        $this->assertStringContainsString($journalText, $context);
    }

    public function test_a_version_published_to_a_terminal_agent_reaches_it_once_at_its_next_tool_call(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $run = $this->startedChat();
        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);

        $this->app->call([new InstallAgentPublication($run->actorId, 1), 'handle']);

        $sessionCall = new HookCall(
            'SessionStart',
            [
                'source' => 'startup',
            ],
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

        $unchanged = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->dispatch(new CreateUserInstructionCommand(CreateUserInstructionData::from([
            'name' => 'Deploy',
            'body' => 'Deploy only from the main branch.',
        ])));

        $this->dispatch(new PublishAgentFilesCommand([$run->actorId]));

        $this->app->call([new InstallAgentPublication($run->actorId, 2), 'handle']);

        $newerText = $this->app->make(InstructionComposer::class)->textFor($agent);
        $published = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');
        $again = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->assertStringNotContainsString($newerText, $unchanged);
        $this->assertStringContainsString($newerText, $published);
        $this->assertStringNotContainsString($newerText, $again);
    }
}
