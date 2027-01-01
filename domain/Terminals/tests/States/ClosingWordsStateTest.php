<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\Models\ActorFrame;
use App\Mcp\JournalServer;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Tests\Support\PlaysWrittenTurns;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Contracts\AnsweredMessageReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\States\ClosingWordsState;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Domain\Terminals\Tests\Support\RemindersDomain;
use Domain\Terminals\Tests\Support\RemindersRootState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Engine\Fixtures\OutsidersDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ClosingWordsState::class)]
final class ClosingWordsStateTest extends EngineTestCase
{
    use PlaysWrittenTurns;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;
    use SeedsOutsiders;
    use StartsBackgroundProcesses;
    use StartsTerminalChats;

    private const string CLOSING_WORDS = 'The folder is renamed.';

    private const string SENT_ANSWER = <<<'TEXT'
        You are right: the field "Material" is something one shop made up, so it does not belong in the defaults. I put it
        there for the first test shop and take it out now. For a shop that has it, we add it in step 2, Confirm the
        mapping, for that customer only. All of that already works.
        TEXT;

    /**
     * The same as the answer in other words, as an agent closes its turn with.
     */
    private const string GREETING = "Hello there.\n\nWhat shall we do today?";

    private const string REPEATED_CLOSING = <<<'TEXT'
        You are right: "Material" is something one shop made up, so I have taken it out of the defaults. For a shop that
        has it, you and I add it in step 2, Confirm the mapping, for that customer only. It works already.
        TEXT;

    public function test_the_closing_words_of_a_turn_become_the_agents_message_once(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::CLOSING_WORDS, $messages[0]->body);
        $this->assertSame($chat->agent_actor_id, $messages[0]->actorId);
    }

    public function test_closing_words_of_only_a_zero_are_written(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', ['last_assistant_message' => '0']);

        $this->assertSame(['0'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_closing_words_longer_than_a_message_holds_are_written_whole_in_messages_in_their_order(): void
    {
        $chat = $this->chat();
        $paragraph = str_repeat('a', 15_000);
        $words = implode("\n\n", [$paragraph, str_repeat('b', 15_000), str_repeat('c', 15_000)]);

        $this->hook($chat, 'Stop', ['last_assistant_message' => $words]);

        $bodies = array_column($this->messagesOf($chat), 'body');

        $this->assertSame([$paragraph, str_repeat('b', 15_000), str_repeat('c', 15_000)], $bodies);
    }

    public function test_the_same_closing_words_in_a_new_turn_are_written_again(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $closing = array_filter(
            $this->messagesOf($chat),
            static fn ($message): bool => $message->body === self::CLOSING_WORDS,
        );

        $this->assertCount(2, $closing);
    }

    public function test_closing_words_that_could_not_be_written_are_written_at_the_next_stop(): void
    {
        $chat = $this->chat();
        $isFailing = true;

        Message::creating(static function () use (&$isFailing): void {
            if ($isFailing) {
                throw new RuntimeException('The database is gone.');
            }
        });

        $this->assertThrows(
            fn () => $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]),
            RuntimeException::class,
        );

        $isFailing = false;

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertCount(1, $this->messagesOf($chat));
    }

    public function test_a_stop_without_closing_words_writes_nothing(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', []);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    public function test_the_closing_words_of_a_stop_the_journal_lets_through_are_the_reply_of_the_turn(): void
    {
        Event::fake([TurnReplyWritten::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        Event::assertDispatched(
            TurnReplyWritten::class,
            static fn (TurnReplyWritten $written): bool => $written->inboxId === $chat->inbox_id,
        );
    }

    public function test_the_closing_words_answer_the_message_that_started_the_turn_of_an_idle_terminal(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $hello = $this->asActor($chat->owner_id, static fn () => $inboxes->send($chat->inbox_id, 'hello'));
        $prompt = JournalPrompt::of(__('agents.prompts.message_waiting'));
        $tool = 'mcp__journal__messages_read';

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => $prompt]);
        $this->asActor(
            $chat->agent_actor_id,
            static fn () => $inboxes->read([$chat->inbox_id], [$hello->id => $hello->version]),
        );

        $finished = new HookCall('PostToolUse', [], ToolType::Journal, toolName: new Some($tool));
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $this->asActor($agent, fn () => $this->dispatch(new ListenHooksCommand($chat->agent_actor_id, [$finished])));

        $stopped = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame('', $stopped->reason->getOrElse(''));
    }

    public function test_each_text_the_agent_showed_in_the_turn_stands_in_the_chat_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $texts->add($origin, RunTextPieceData::new('first', 0, "I look at\n"));
        $texts->add($origin, RunTextPieceData::new('first', 1, 'the folder.'));
        $texts->add($origin, RunTextPieceData::new('last', 0, 'The folder is'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);
        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Nothing left.']);

        $bodies = array_column($this->messagesOf($chat), 'body');

        $this->assertSame(
            ["I look at\nthe folder.", self::CLOSING_WORDS, 'Go on.', 'Nothing left.'],
            array_slice($bodies, -4),
        );
    }

    public function test_a_text_that_began_before_someone_elses_message_stays_whole_above_it(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $inboxes = $this->domain(InboxesApi::class);

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $texts->add($origin, RunTextPieceData::new('first', 0, 'I look at the folder.'));
        $texts->add($origin, RunTextPieceData::new('last', 0, "It is there.\n"));

        $sent = $this->asActor($chat->owner_id, fn () => $inboxes->send($chat->inbox_id, 'Call it notes.'));

        $this->asActor($chat->agent_actor_id, function () use ($inboxes, $chat, $sent): void {
            $inboxes->read([$chat->inbox_id], [$sent->id => $sent->version]);

            $inboxes->addReaction($chat->inbox_id, $sent->id, Reaction::ThumbsUp);
        });

        $texts->add($origin, RunTextPieceData::new('last', 1, 'Now it is called notes.'));

        $closing = ['last_assistant_message' => "It is there.\nNow it is called notes."];

        $this->receivedHook($run->id, $chat, 'Stop', $closing);

        $this->assertSame([
            'Rename the folder.',
            'I look at the folder.',
            "It is there.\nNow it is called notes.",
            'Call it notes.',
        ], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_each_text_of_a_turn_stands_where_the_agent_wrote_it_live_and_after_a_reload(): void
    {
        Event::fake([ChatAgentWordsWritten::class]);

        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $texts = $this->app->make(RunTextLog::class);

        $say = static fn (string $words) => $texts->add($origin, RunTextPieceData::new($words, 0, $words));

        $this->playTurn($origin, $chat->inbox_id, $chat->owner_id, $say);

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::LAST_WORDS]);

        $this->assertStandsInOrder($chat->inbox_id);
    }

    public function test_with_someone_of_another_journal_in_the_chat_only_the_closing_words_are_written(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $inboxes = $this->domain(InboxesApi::class);
        $outsider = $this->outsider();

        $this->letIn($outsider, $chat->inbox_id);

        $inboxes->addMember($chat->inbox_id, $outsider->actorId());

        $texts->add($origin, RunTextPieceData::new('first', 0, 'I open the key file.'));

        $this->asActor($outsider, static fn () => $inboxes->send($chat->inbox_id, 'Hello.'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame(
            ['Hello.', self::CLOSING_WORDS],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_the_closing_words_never_go_to_an_outsider_whose_message_the_agent_only_read(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $outsider = $this->outsider();
        $shared = $this->sharedInbox($outsider, $agent);
        $question = $this->asActor($outsider, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '']);
        $this->asActor($agent, static fn () => $inboxes->read([$shared->id], [$question->id => $question->version]));
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $inShared = $inboxes->findMessages(MessageFilters::inInbox($shared->id)->first(20));

        $this->assertSame(['Do the tests pass?'], $inShared->pluck('body')->values()->all());
        $this->assertSame([self::CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_what_the_agent_wrote_also_stands_before_a_message_someone_else_sends_with_the_tool(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('first', 0, 'I look at the folder.'));

        $this->asActor($chat->owner_id, fn () => JournalServer::tool(CreateMessageTool::class, [
            'to' => $chat->inbox_id,
            'body' => 'Call it notes.',
        ])->assertHasNoErrors());

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'I look at the folder.']);

        $this->assertSame(
            ['Rename the folder.', 'I look at the folder.', 'Call it notes.'],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_what_the_agent_wrote_before_a_tool_stands_in_the_chat_at_that_moment_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $inboxes = $this->domain(InboxesApi::class);

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $texts->add($origin, RunTextPieceData::new('first', 0, 'I look at the folder.'));

        $this->receivedHook($run->id, $chat, 'PreToolUse', []);

        $this->asActor($chat->agent_actor_id, fn () => $inboxes->send($chat->inbox_id, 'It is there.'));

        $this->receivedHook($run->id, $chat, 'PreToolUse', []);

        $texts->add($origin, RunTextPieceData::new('last', 0, self::CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame([
            'Rename the folder.',
            'I look at the folder.',
            'It is there.',
            self::CLOSING_WORDS,
        ], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_block_with_a_reply_command_goes_out_before_a_tool_and_not_again_at_the_stop(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $inboxes = $this->domain(InboxesApi::class);

        $asker = $this->actor();
        $other = $this->openInbox('Other', $asker, $agent);
        $question = $this->asActor($asker, fn () => $inboxes->send($other->id, 'Status?'));

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $texts->add($origin, RunTextPieceData::new(
            'first',
            0,
            "Looking.\n![reply:inbox={$other->id},message={$question->id}]\nOn it.\n![end]\nBack to work.",
        ));

        $this->receivedHook($run->id, $chat, 'PreToolUse', []);

        $texts->add($origin, RunTextPieceData::new('last', 0, self::CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $elsewhere = $inboxes->findMessages(MessageFilters::inInbox($other->id)->first(20))->values()->all();

        $this->assertSame(['Status?', 'On it.'], array_column($elsewhere, 'body'));

        $this->assertSame(
            ['Rename the folder.', "Looking.\n\nBack to work.", self::CLOSING_WORDS],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_the_first_line_of_a_turn_another_agent_started_says_who_it_is_for(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $asker = $this->agentActor();

        $this->startedByMessageOf($run->id, $chat, $asker);

        $this->lineBeforeTool($run->id, $chat, 'first', 'I look.');
        $this->lineBeforeTool($run->id, $chat, 'second', 'Found it.');

        $this->assertSame([$asker->actorId(), ''], $this->writtenForIn($chat));
    }

    public function test_a_line_after_the_user_wrote_in_the_turn_is_for_the_user_again(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);

        $this->startedByMessageOf($run->id, $chat, $this->agentActor());
        $this->travel(1)->seconds();
        $this->asActor($chat->owner_id, static fn () => $inboxes->send($chat->inbox_id, 'And now?'));
        $this->lineBeforeTool($run->id, $chat, 'first', 'I look.');

        $this->assertSame(['', ''], $this->writtenForIn($chat));
    }

    public function test_a_line_of_a_turn_the_user_started_is_for_nobody_else(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);
        $this->lineBeforeTool($run->id, $chat, 'first', 'I look.');

        $this->assertSame(['', ''], $this->writtenForIn($chat));
    }

    public function test_a_line_after_a_work_line_of_a_subagent_is_for_nobody_else(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $filters = AgentFilters::forActors($chat->agent_actor_id);
        $child = $this->childOf($this->domain(AgentsApi::class)->findFirst($filters)->get());
        $sharedId = $this->domain(InboxesApi::class)->findFirst(InboxFilters::forActor($child))->get()->id;

        $this->startedByMessageOf($run->id, $chat, $child, $sharedId);
        $this->lineBeforeTool($run->id, $chat, 'first', 'I look.');

        $this->assertSame([''], $this->writtenForIn($chat));
    }

    public function test_a_text_the_driver_tells_of_with_a_tool_stands_once_also_when_the_turn_closes_with_it(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $shownTexts = ['journal_texts' => [[
            'id' => 'line-1',
            'text' => self::CLOSING_WORDS,
        ]]];

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $shownTexts);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $shownTexts);

        $texts->add($origin, RunTextPieceData::new('shown-1', 0, 'The folder is '));

        $this->assertSame([], $texts->textsOf($origin));

        $texts->add($origin, RunTextPieceData::new('shown-1', 1, 'renamed.'));

        $this->receivedHook($run->id, $chat, 'PreToolUse', $shownTexts);

        $texts->add($origin, RunTextPieceData::new('shown-2', 0, self::CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame(['Rename the folder.', self::CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    /**
     * The order in which a line and a message of one step reach the journal: the tool writes the message while the hooks
     * of the step still wait to be handled.
     */
    #[TestWith([true, false, true])]
    #[TestWith([true, true, true])]
    #[TestWith([false, false, true])]
    #[TestWith([true, false, false])]
    #[TestWith([true, true, false])]
    #[TestWith([false, false, false])]
    public function test_a_line_before_a_message_sent_while_its_hooks_waited_stays_out(
        bool $usesClaude,
        bool $hasReactionBetween,
        bool $worksOn,
    ): void {
        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $callId = (string) Str::ulid();
        $line = [
            'id' => 'line',
            'text' => 'I look at the folder.',
            'millisecondsAgo' => 300,
        ];

        // A line older than the run counts as none of its texts.
        $this->travel(10)->seconds();

        $this->withToken('a-terminal-token')->postJson('/agent/mcp/v1', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'messages_create',
                'arguments' => ['to' => $chat->inbox_id, 'body' => 'A report.'],
                '_meta' => [$usesClaude ? 'claudecode/toolUseId' : 'callId' => $callId],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        if ($hasReactionBetween) {
            $reaction = [
                'tool_name' => 'mcp__journal__message_reactions_add',
                'tool_use_id' => (string) Str::ulid(),
                'journal_texts' => [$line],
            ];

            $this->receivedHook($run->id, $chat, 'PreToolUse', $reaction, ToolType::Journal);
            $this->receivedHook($run->id, $chat, 'PostToolUse', $reaction, ToolType::Journal);
        }

        $message = [
            'tool_name' => 'mcp__journal__messages_create',
            'tool_use_id' => $callId,
            'tool_input' => ['to' => $chat->inbox_id],
            'journal_texts' => [$line],
        ];

        $this->receivedHook($run->id, $chat, 'PreToolUse', $message, ToolType::Journal);
        $this->receivedHook($run->id, $chat, 'PostToolUse', $message, ToolType::Journal);

        if ($worksOn) {
            $this->receivedHook($run->id, $chat, 'PreToolUse', ['tool_name' => 'Bash'], ToolType::Shell);
        } else {
            $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'I replied in the journal.']);
        }

        $this->assertSame(['A report.'], array_column($this->messagesOf($chat), 'body'));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_words_that_only_close_an_answer_sent_with_a_tool_are_not_written(bool $usesClaude): void
    {
        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        $memory = ['tool_name' => 'mcp__journal__memories_create'];

        $this->receivedHook($run->id, $chat, 'PostToolUse', $memory, ToolType::Journal);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'I replied in the journal.']);

        $this->assertSame(['A report.'], array_column($this->messagesOf($chat), 'body'));

        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        $this->receivedHook($run->id, $chat, 'PostToolUse', ['tool_name' => 'Bash'], ToolType::Shell);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $bodies = array_column($this->messagesOf($chat), 'body');

        $this->assertSame(['A report.', self::CLOSING_WORDS], $bodies);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_message_that_repeats_a_text_already_in_the_chat_takes_its_place(bool $usesClaude): void
    {
        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $question = $this->askIn($chat, 'Hai');
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $texts = $this->app->make(RunTextLog::class);

        $texts->add($origin, RunTextPieceData::new('greeting', 0, self::GREETING));
        $this->requestTool($origin, 'Read', ['file_path' => '/app/README.md']);
        $this->answerWith($chat, str_replace("\n\n", " \n \n", self::GREETING), $question->id);

        $messages = array_slice($this->messagesOf($chat), -2);

        $this->assertSame(['Hai', self::GREETING], array_column($messages, 'body'));
        $this->assertTrue($messages[1]->repliesToMessageId->isSameAs(new Some($question->id)));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_closing_words_that_repeat_the_message_just_sent_are_not_written(bool $usesClaude): void
    {
        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $question = $this->askIn($chat, 'Hai');

        $this->answerWith($chat, self::GREETING, $question->id);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::GREETING."\n"]);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::GREETING."\n"]);

        $bodies = array_column($this->messagesOf($chat), 'body');

        $this->assertSame(['Hai', self::GREETING], array_slice($bodies, -2));
    }

    public function test_a_text_still_on_an_open_chat_leaves_it_when_a_message_there_says_it(): void
    {
        Event::fake([ChatAgentWordsWritten::class]);

        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->answerWith($chat, self::GREETING);
        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('greeting', 0, self::GREETING));
        $this->answerWith($chat, self::GREETING);

        $words = Event::dispatched(ChatAgentWordsWritten::class)->last()[0]->words;

        $this->assertSame([], $words->replies);
        $this->assertCount(1, $this->messagesOf($chat));
    }

    public function test_words_after_an_answer_to_an_earlier_message_are_written_as_the_answer_to_the_newest(): void
    {
        $chat = $this->chat();
        $earlier = $this->askIn($chat, 'Write a story.');
        $newest = $this->askIn($chat, 'Is the harbour open?');

        $this->sendAnswer($chat->driver_run_id, $chat, $chat->inbox_id, repliesToMessageId: new Some($earlier->id));
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'It is open.']);

        $this->assertSame(['A report.', 'It is open.'], $this->bodiesOfAgentIn($chat));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '']);
        $this->sendAnswer($chat->driver_run_id, $chat, $chat->inbox_id, repliesToMessageId: new Some($newest->id));
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'I replied in the journal.']);

        $this->assertSame(['A report.', 'It is open.', 'A report.'], $this->bodiesOfAgentIn($chat));
    }

    public function test_words_of_a_refused_stop_that_only_closed_an_answer_are_not_written(): void
    {
        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $texts = $this->app->make(RunTextLog::class);

        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        $texts->add($origin, RunTextPieceData::new('shown', 0, 'I replied in the journal.'));

        $stop = ['last_assistant_message' => 'I replied in the journal.'];
        $refused = $this->receivedHook($run->id, $chat, 'Stop', $stop);

        $texts->add($origin, RunTextPieceData::new('result', 0, self::CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'PreToolUse', ['tool_name' => 'Read'], ToolType::Read);

        $this->assertSame(HookDecision::Deny, $refused->decision);

        $this->assertSame(
            ['A report.', self::CLOSING_WORDS],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    #[TestWith([''])]
    #[TestWith(['Logged it.'])]
    public function test_a_stop_after_a_refused_one_writes_no_words_that_only_closed_an_answer(string $words): void
    {
        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        $stop = ['last_assistant_message' => 'I replied in the journal.'];
        $refused = $this->receivedHook($run->id, $chat, 'Stop', $stop);

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => $words]);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(['A report.'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_line_that_waited_before_a_tool_of_the_journal_stands_above_what_came_after_it(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->travel(10)->seconds();

        $this->freezeSecond();

        $this->receivedHook($run->id, $chat, 'PreToolUse', [
            'tool_name' => 'mcp__journal__tasks_index',
            'tool_input' => [],
            'tool_use_id' => 'call-1',
            'journal_texts' => [[
                'id' => 'line-1',
                'text' => 'I look at the tasks.',
                'secondsAgo' => 2,
            ]],
        ]);

        $writtenAt = now()->subSeconds(2);

        $this->travel(5)->seconds();

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'There are three.']);

        $messages = array_slice($this->messagesOf($chat), -2);

        $this->assertSame(['I look at the tasks.', 'There are three.'], array_column($messages, 'body'));
        $this->assertTrue($writtenAt->equalTo($messages[0]->createdAt));
        $this->assertTrue(now()->equalTo($messages[1]->createdAt));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_words_that_only_close_an_answer_in_the_chat_leave_no_question_elsewhere_open(
        bool $isRefusedBefore,
    ): void {
        Queue::fake([ReplyToMessage::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $user = $this->newActor();
        $other = $this->openInbox('Tests', [$agent, $user]);
        $question = $this->asActor($user, static fn () => $inboxes->send($other->id, 'Do the tests pass?'));
        $prompt = JournalPrompt::of("[inbox={$other->id}, message={$question->id}, from=Ada]\n\nDo the tests pass?");
        $stop = ['last_assistant_message' => 'I replied in the journal.'];

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => $prompt]);
        $this->asActor($agent, static fn () => $inboxes->read([$other->id], [$question->id => $question->version]));
        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        if ($isRefusedBefore) {
            $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));
            $this->receivedHook($run->id, $chat, 'Stop', $stop);
            $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 50));
            $this->receivedHook($run->id, $chat, 'PostToolUse', ['tool_name' => 'Bash'], ToolType::Shell);

            $stop = [];
        }

        $refused = $this->receivedHook($run->id, $chat, 'Stop', $stop);

        $this->assertStringContainsString($question->id, $refused->reason->getOrElse(''));
        $this->assertSame(['A report.'], array_column($this->messagesOf($chat), 'body'));

        $this->asActor($agent, static fn () => $inboxes->send($other->id, 'All of them.', new Some($question->id)));

        $allowed = $this->receivedHook($run->id, $chat, 'Stop', []);

        $this->assertNotSame(HookDecision::Deny, $allowed->decision);
        $this->assertSame(['A report.'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_closing_words_shown_only_after_the_turn_ended_are_not_written_at_the_next_message(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->sendAnswer($run->id, $chat, $chat->inbox_id);

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $shown = RunTextPieceData::new('shown', 0, self::CLOSING_WORDS);

        $this->app->make(RunTextLog::class)->add($origin, $shown);

        $before = count($this->messagesOf($chat));

        $this->domain(InboxesApi::class)->send($chat->inbox_id, 'And the other folder?');

        $this->assertSame(
            ['And the other folder?'],
            array_column(array_slice($this->messagesOf($chat), $before), 'body'),
        );
    }

    public function test_closing_words_shown_again_once_nothing_remembers_the_turn_are_not_written_twice(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        Cache::flush();

        $shown = RunTextPieceData::new('shown', 0, self::CLOSING_WORDS);

        $this->app->make(RunTextLog::class)->add($origin, $shown);

        $this->domain(InboxesApi::class)->send($chat->inbox_id, 'And the other folder?');

        $this->assertSame(
            [self::CLOSING_WORDS, 'And the other folder?'],
            array_column(array_slice($this->messagesOf($chat), -2), 'body'),
        );
    }

    #[TestWith([true, true])]
    #[TestWith([false, true])]
    #[TestWith([true, false])]
    #[TestWith([false, false])]
    public function test_delivery_elsewhere_leaves_the_closing_words(bool $usesClaude, bool $usesAgentNumber): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $recipient = $this->agentOn($this->codexAccount('Recipient'));
        $sender = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->openInbox('Another chat', $sender, $recipient);
        $to = $usesAgentNumber ? "agent:{$recipient->number}" : $other->id;

        $this->sendAnswer($run->id, $chat, $to, isRefused: $usesAgentNumber);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame([self::CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($other->id)->first(5));

        $this->assertCount($usesAgentNumber ? 0 : 1, $messages);
    }

    public function test_an_answer_that_could_not_be_sent_leaves_the_closing_words(): void
    {
        $chat = $this->chat();
        $payload = ['tool_input' => ['to' => $chat->inbox_id]];
        $toolName = new Some('mcp__journal__messages_create');
        $call = new HookCall('PostToolUse', $payload, ToolType::Journal, toolName: $toolName, isFailedTool: true);

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame([self::CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_what_an_agent_closes_with_after_a_question_of_another_agent_answers_that_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->newActor();
        $shared = $this->openInbox('Tests', [$agent, $other]);
        $question = $this->asActor($other, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '']);
        $this->asActor($agent, static fn () => $inboxes->read([$shared->id], [$question->id => $question->version]));
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'All of them.']);

        $answer = $inboxes->findMessages(MessageFilters::inInbox($shared->id)->withQuoteAndFiles()->last(1))->first();

        $this->assertSame('All of them.', $answer->body);
        $this->assertSame($question->id, $answer->quotedMessage()->get()->id);
        $this->assertSame([], $this->messagesOf($chat));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => 'How are you?']);
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'Fine.']);

        $this->assertSame(['How are you?', 'Fine.'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_an_answer_to_another_agent_reads_its_reply_commands(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->newActor();
        $shared = $this->openInbox('Tests', [$agent, $other]);
        $elsewhere = $this->openInbox('Elsewhere', [$agent, $this->newActor()]);
        $question = $this->asActor($other, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '']);

        $this->asActor($agent, static fn () => $inboxes->read([$shared->id], [$question->id => $question->version]));

        $words = "All of them.\n![reply:inbox={$elsewhere->id}]\nFor you too.";

        $this->hook($chat, 'Stop', ['last_assistant_message' => $words]);

        $bodies = static fn (string $inboxId): array => $inboxes
            ->findMessages(MessageFilters::inInbox($inboxId)->first(20))
            ->pluck('body')
            ->values()
            ->all();

        $this->assertSame(['For you too.'], $bodies($elsewhere->id));
        $this->assertSame(['Do the tests pass?', "All of them.\n"], $bodies($shared->id));
    }

    public function test_the_answer_goes_to_the_question_the_turn_was_started_for_not_a_newer_one_read_since(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $first = $this->newActor();
        $second = $this->agentActor();
        $asking = $this->openInbox('Tests', [$agent, $first]);
        $other = $this->openInbox('Docs', [$agent, $second]);
        $question = $this->asActor($first, static fn () => $inboxes->send($asking->id, 'Do the tests pass?'));
        $later = $this->asActor($second, static fn () => $inboxes->send($other->id, 'Are the docs done?'));

        $prompt = JournalPrompt::of("[inbox={$asking->id}, message={$question->id}, from=Ada]\n\nDo the tests pass?");

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => $prompt]);

        $inboxIds = [$asking->id, $other->id];

        $versions = [
            $question->id => $question->version,
            $later->id => $later->version,
        ];

        $this->asActor($agent, static fn () => $inboxes->read($inboxIds, $versions));

        $this->hook($chat, 'Stop', ['last_assistant_message' => 'All of them.']);

        $answer = $inboxes->findMessages(MessageFilters::inInbox($asking->id)->withQuoteAndFiles()->last(1))->first();
        $inOther = $inboxes->findMessages(MessageFilters::inInbox($other->id)->last(5))->pluck('body')->all();

        $this->assertSame('All of them.', $answer->body);
        $this->assertSame($question->id, $answer->quotedMessage()->get()->id);
        $this->assertSame(['Are the docs done?'], $inOther);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_closing_words_answer_a_line_of_a_subagent_only_when_it_asks_for_an_answer(bool $asks): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $filters = AgentFilters::forActors($chat->agent_actor_id);
        $parent = $this->domain(AgentsApi::class)->findFirst($filters)->get();
        $child = $this->childOf($parent);
        $sharedId = $inboxes->findFirst(InboxFilters::forActor($child))->get()->id;
        $copy = new Some(new MessageCopy(requestsAnswer: $asks));
        $line = $this->asActor($child, static fn () => $inboxes->send($sharedId, 'I read the tests.', copy: $copy));

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '']);
        $this->asActor($parent, static fn () => $inboxes->read([$sharedId], [$line->id => $line->version]));
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'Now a dry run.']);

        $toChild = $inboxes->findMessages(MessageFilters::inInbox($sharedId)->writtenBy($parent)->last(1))->first();

        $this->assertSame($asks ? [] : ['Now a dry run.'], $this->bodiesOfAgentIn($chat));
        $this->assertSame($asks ? 'Now a dry run.' : 'Read the tests.', $toChild->body);
    }

    public function test_an_answer_to_another_agent_arrives_also_when_the_stop_is_refused(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->newActor();
        $shared = $this->openInbox('Tests', [$agent, $other]);
        $question = $this->asActor($other, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => '']);

        $this->asActor($agent, static fn () => $inboxes->read([$shared->id], [$question->id => $question->version]));

        $refused = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'All of them.']);

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => '']);

        $answers = $inboxes->findMessages(MessageFilters::inInbox($shared->id)->first(5));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(['Do the tests pass?', 'All of them.'], $answers->pluck('body')->values()->all());
    }

    #[TestWith(['cut' => 1])]
    #[TestWith(['cut' => 0])]
    public function test_a_whole_answer_stays_when_the_agent_answers_a_message_that_came_during_it_with_a_tool(
        int $cut,
    ): void {
        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $paragraphs = ["A river begins small.\n\n", "It grows.\n\n", 'It ends in the sea.'];

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Write about rivers.']);

        foreach ($paragraphs as $index => $paragraph) {
            if ($index === $cut) {
                $this->asActor(
                    $chat->owner_id,
                    fn () => $this->domain(InboxesApi::class)->send($chat->inbox_id, 'And about ducks.'),
                );
            }

            $texts->add($origin, RunTextPieceData::new('rivers', $index, $paragraph));
        }

        $refused = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => implode($paragraphs)]);

        $texts->add($origin, RunTextPieceData::new('ducks', 0, 'Ducks love it.'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Ducks love it.']);
        $this->sendAnswer($run->id, $chat, $chat->inbox_id);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Done.']);

        $bodies = $this->bodiesOfAgentIn($chat);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(1, substr_count(implode("\n", $bodies), 'A river begins small.'));
        $this->assertSame(1, substr_count(implode("\n", $bodies), 'It ends in the sea.'));

        $this->assertLessThan(
            array_search('A report.', $bodies, true),
            array_find_key($bodies, str_contains(?, 'It ends in the sea.')),
        );
    }

    public function test_the_words_of_a_refused_stop_stand_before_those_of_the_stop_after_it(): void
    {
        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $refused = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'It is renamed.']);

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Logged it.']);

        $this->assertSame(HookDecision::Deny, $refused->decision);

        $this->assertSame(
            ['Rename the folder.', 'It is renamed.', 'Logged it.'],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_a_report_the_agent_repeats_after_a_refused_stop_stands_once_in_the_chat(): void
    {
        $this->dispatch(new UpdateSettingCommand(RemindersRootState::TOOL_USES_BEFORE_REMINDER, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $report = "It is renamed.\n\nThe links still work.";

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('report', 0, $report));
        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('memory', 0, 'I keep a memory.'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => $report]);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => "{$report}\n\nMemory kept."]);

        $this->assertSame(
            ['Rename the folder.', $report, 'I keep a memory.', 'Memory kept.'],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_closing_words_that_repeat_the_answer_in_the_chat_are_sent_back_once_for_only_the_news(): void
    {
        $chat = $this->answeredChat();

        $this->assertSame(HookDecision::Deny, $this->stopWith($chat, self::REPEATED_CLOSING)->decision);
        $this->assertSame([self::SENT_ANSWER], $this->bodiesOfAgentIn($chat));

        $this->stopWith($chat, 'The upload is done too.');

        $this->assertSame([self::SENT_ANSWER, 'The upload is done too.'], $this->bodiesOfAgentIn($chat));
    }

    public function test_closing_words_called_important_are_written_also_when_they_repeat_the_answer(): void
    {
        $chat = $this->answeredChat();

        $this->assertNotSame(
            HookDecision::Deny,
            $this->stopWith($chat, "![[Important]]\n".self::REPEATED_CLOSING)->decision,
        );

        $this->assertSame([self::SENT_ANSWER, self::REPEATED_CLOSING], $this->bodiesOfAgentIn($chat));
        $this->assertSame([false, true], array_column($this->messagesOf($chat), 'isImportant'));
    }

    public function test_closing_words_that_repeat_an_important_answer_are_sent_back_also_with_the_tag(): void
    {
        $chat = $this->chat();
        $words = "![[Important]]\n".self::SENT_ANSWER;
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($chat->agent_actor_id, static fn () => $inboxes->send($chat->inbox_id, $words));

        $decision = $this->stopWith($chat, "![[Important]]\n".self::REPEATED_CLOSING)->decision;

        $this->assertSame(HookDecision::Deny, $decision);
        $this->assertSame([self::SENT_ANSWER], $this->bodiesOfAgentIn($chat));
    }

    #[TestWith([''])]
    #[TestWith([TurnReply::NOTHING_NEW])]
    public function test_an_agent_with_nothing_new_leaves_no_message(string $words): void
    {
        $chat = $this->answeredChat();

        $this->stopWith($chat, self::REPEATED_CLOSING);

        $this->assertNotSame(HookDecision::Deny, $this->stopWith($chat, $words)->decision);
        $this->assertSame([self::SENT_ANSWER], $this->bodiesOfAgentIn($chat));
    }

    public function test_nothing_new_leaves_no_message_below_an_answer(): void
    {
        $chat = $this->answeredChat();

        $this->stopWith($chat, TurnReply::NOTHING_NEW);

        $this->assertSame([self::SENT_ANSWER], $this->bodiesOfAgentIn($chat));
    }

    public function test_closing_words_after_a_message_sent_halfway_are_still_written(): void
    {
        $chat = $this->chat();
        $child = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $parent = $this->agentOn($this->codexAccount('Parent'));
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($chat->inbox_id, $parent->actorId());

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $chat->inbox_id, 'Read the routes.', $data),
        ));

        $inboxes->removeMember($chat->inbox_id, $chat->owner_id);

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => JournalPrompt::of('Go on.')]);
        $this->sendAnswer($chat->driver_run_id, $chat, $chat->inbox_id);
        $this->hook($chat, 'PreToolUse', ['tool_name' => 'Bash', 'tool_use_id' => 'after-the-message']);

        $this->stopWith($chat, 'The routes all pass.');

        $this->assertSame(['A report.', 'The routes all pass.'], $this->bodiesOfAgentIn($chat));
    }

    public function test_a_message_sent_to_another_chat_after_more_work_keeps_the_closing_words(): void
    {
        $chat = $this->chat();
        $child = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $parent = $this->agentOn($this->codexAccount('Parent'));
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($chat->inbox_id, $parent->actorId());

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $chat->inbox_id, 'Read the routes.', $data),
        ));

        $inboxes->removeMember($chat->inbox_id, $chat->owner_id);

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => JournalPrompt::of('Go on.')]);
        $this->sendAnswer($chat->driver_run_id, $chat, $chat->inbox_id);
        $this->hook($chat, 'PreToolUse', ['tool_name' => 'Bash', 'tool_use_id' => 'after-the-message']);

        $other = $this->openInbox('Elsewhere', [$this->domain(ActorResolver::class)->actorOf($child->actorId), $parent]);
        $this->sendAnswer($chat->driver_run_id, $chat, $other->id);

        $this->stopWith($chat, 'The routes all pass.');

        $this->assertSame(['A report.', 'The routes all pass.'], $this->bodiesOfAgentIn($chat));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_nothing_new_after_a_report_keeps_text_only_for_a_user(bool $hasUser): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $questioner = $chat->owner_id;

        if (! $hasUser) {
            $starter = $this->agentActor();

            $this->asActor($chat->owner_id, function () use ($chat, $inboxes, $starter): void {
                $inboxes->addMember($chat->inbox_id, $starter->actorId());

                $inboxes->removeMember($chat->inbox_id, $chat->owner_id);
            });

            $questioner = $starter;
        }

        $question = $this->asActor($questioner, fn () => $inboxes->send($chat->inbox_id, 'Check the folder.'));

        $run = DriverRun::query()->findOrFail($chat->driver_run_id);

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', [
            'prompt' => JournalPrompt::of(
                "[inbox={$chat->inbox_id}, message={$question->id}, from=Ada]\n\nCheck the folder.",
            ),
        ]);

        $this->asActor($chat->agent_actor_id, fn () => $inboxes->send(
            $chat->inbox_id,
            'A report.',
            new Some($question->id),
        ));

        $answered = $this->mock(AnsweredMessageReader::class);

        $answered->shouldReceive('answeredBy')->andReturn(new Some($question->id));

        $this->app->instance(AnsweredMessageReader::class, $answered);

        $origin = $run->origin();
        $texts = $this->app->make(RunTextLog::class);

        $texts->add($origin, RunTextPieceData::new('first', 0, 'I checked the folder.'));
        $texts->add($origin, RunTextPieceData::new('middle', 0, 'The names are consistent.'));
        $texts->add($origin, RunTextPieceData::new('last', 0, 'The links work.'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => TurnReply::NOTHING_NEW]);

        $shown = implode("\n\n", ['I checked the folder.', 'The names are consistent.', 'The links work.']);
        $expected = $hasUser ? ['A report.', $shown] : ['A report.'];

        $this->assertSame($expected, $this->bodiesOfAgentIn($chat));
    }

    /**
     * @param  string  $words
     * @param  Reaction  $reaction
     * @param  list<string>  $written  what the turn leaves in the chat
     */
    #[TestWith(['Done', Reaction::ThumbsUp, []])]
    #[TestWith([TurnReply::NOTHING_NEW, Reaction::Eyes, []])]
    #[TestWith([TurnReply::NOTHING_NEW, Reaction::ThumbsUp, []])]
    #[TestWith(['The port is closed.', Reaction::Eyes, ['The port is closed.']])]
    public function test_nothing_new_leaves_no_message_after_any_reaction(
        string $words,
        Reaction $reaction,
        array $written,
    ): void {
        $chat = $this->answeredChat();
        $inboxes = $this->domain(InboxesApi::class);
        $thanks = $this->asActor($this->actor()->actorId(), static fn () => $inboxes->send($chat->inbox_id, 'Thanks!'));

        $this->asActor(
            $chat->agent_actor_id,
            static fn () => $inboxes->addReaction($chat->inbox_id, $thanks->id, $reaction),
        );

        $this->stopWith($chat, $words);

        $this->assertSame([self::SENT_ANSWER, ...$written], $this->bodiesOfAgentIn($chat));
    }

    public function test_nothing_new_stays_out_of_a_chat_the_agent_wrote_nothing_in(): void
    {
        $silent = $this->chat();

        $this->stopWith($silent, TurnReply::NOTHING_NEW);

        $this->assertSame([], $this->bodiesOfAgentIn($silent));
    }

    /**
     * @param  bool  $isWaiting  whether the subagent waits for a command when its turn ends
     * @param  string  $words  what it closes the turn with
     * @param  list<string>  $written  what the agent above it finds of them
     * @param  bool  $hasUser  whether a user reads along in the chat
     * @param  bool  $usesClaude
     */
    #[TestWith([true, 'I wait for the tests.', ['I wait for the tests.'], false, true])]
    #[TestWith([false, 'The routes are fine.', ['The routes are fine.']])]
    #[TestWith([true, 'I wait for the tests.', ['I wait for the tests.'], true])]
    #[TestWith([true, 'I wait for the tests.', ['I wait for the tests.']])]
    #[TestWith([true, 'Done.', []])]
    #[TestWith([true, '![reply:inbox=INBOX] The first half is in.', ['The first half is in.']])]
    public function test_what_a_subagent_says_while_it_waits_is_narration_but_words_with_a_tag(
        bool $isWaiting,
        string $words,
        array $written,
        bool $hasUser = false,
        bool $usesClaude = false,
    ): void {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $agents = $this->domain(AgentsApi::class);
        $child = $agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $parent = $this->agentOn($this->codexAccount('Parent'));
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);

        $this->domain(InboxesApi::class)->addMember($chat->inbox_id, $parent->actorId());

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $chat->inbox_id, 'Read the routes.', $data),
        ));

        if (! $hasUser) {
            $this->domain(InboxesApi::class)->removeMember($chat->inbox_id, $chat->owner_id);
        }

        if ($isWaiting) {
            $processId = $this->backgroundProcessOf($child, $chat->inbox_id, 'the test suite', 'npm test');
            $command = new AwaitProcessCommand($processId, new Some($chat->inbox_id));

            $this->asActor($child, fn () => $this->dispatch($command));
        }

        $this->stopWith($chat, str_replace('INBOX', $chat->inbox_id, $words));

        $this->assertSame($written, $this->bodiesOfAgentIn($chat));

        $narration = $isWaiting && ! $hasUser && ! str_contains($words, '![reply') ? $written : [];
        $unread = MessageFilters::inInbox($chat->inbox_id)->unreadBy($parent)->narration();

        $this->assertSame($narration, $this->narrationIn($chat));
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMessages($unread));
    }

    /**
     * @param  TerminalChat  $chat
     * @return list<string>
     */
    private function narrationIn(TerminalChat $chat): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->narration())
            ->pluck('body')
            ->values()
            ->all();
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_of_a_turn_for_another_agent_only_the_closing_words_are_written_to_it(bool $usesClaude): void
    {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $child = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $parent = $this->agentOn($this->codexAccount('Parent'));
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), hash('sha256', 'a'), hash('sha256', 'b'));
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($chat->inbox_id, $parent->actorId());

        $briefId = $this->asActor($parent, fn (): string => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $chat->inbox_id, 'Read the routes.', $data),
        )->messageId);

        $inboxes->removeMember($chat->inbox_id, $chat->owner_id);

        $brief = $inboxes->findMessageById($briefId)->get();

        $this->asActor($child, fn () => $inboxes->read([$chat->inbox_id], [$briefId => $brief->version]));

        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('way', 0, 'I open the routes.'));

        $this->hook($chat, 'Stop', ['last_assistant_message' => 'The routes are read.']);

        $this->assertSame(['I open the routes.', 'The routes are read.'], $this->bodiesOfAgentIn($chat));
        $this->assertSame(['I open the routes.'], $this->narrationIn($chat));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_words_written_before_a_message_came_do_not_answer_it(bool $usesClaude): void
    {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $child = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $parent = $this->agentOn($this->codexAccount('Parent'));
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), hash('sha256', 'a'), hash('sha256', 'b'));
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($chat->inbox_id, $parent->actorId());

        $briefId = $this->asActor($parent, fn (): string => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $chat->inbox_id, 'Read the routes.', $data),
        )->messageId);

        $inboxes->removeMember($chat->inbox_id, $chat->owner_id);

        $brief = $inboxes->findMessageById($briefId)->get();

        $this->asActor($child, fn () => $inboxes->read([$chat->inbox_id], [$briefId => $brief->version]));

        $this->travel(1)->minutes();

        $later = $this->asActor($parent, fn (): MessageHeader => $inboxes->send($chat->inbox_id, 'And the pages?'));

        $this->asActor($child, fn () => $inboxes->read([$chat->inbox_id], [$later->id => $later->version]));

        $this->hook($chat, 'Stop', [
            'last_assistant_message' => 'The routes are read.',
            'journal_texts' => [[
                'id' => 'closing',
                'text' => 'The routes are read.',
                'secondsAgo' => 30,
            ]],
        ]);

        $written = $inboxes->findMessages(MessageFilters::inInbox($chat->inbox_id)->writtenBy($child)->last(1));

        $this->assertDatabaseHas('messages', [
            'id' => $written->first()->id,
            'replies_to_message_id' => $briefId,
        ]);

        $report = "before stopping (inbox:{$chat->inbox_id}, message:{$later->id}).";

        $next = $this->receivedHook($chat->driver_run_id, $chat, 'Stop', ['last_assistant_message' => '']);

        $this->assertStringContainsString($report, $next->reason->getOrElse(''));
    }

    public function test_closing_words_the_driver_tells_of_again_in_the_next_turn_are_not_written_twice(): void
    {
        $chat = $this->chat();

        $run = $this->workInRun(
            $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id),
            $chat->inbox_id,
        );

        $shownTexts = ['journal_texts' => [[
            'id' => 'line-1',
            'text' => self::CLOSING_WORDS,
        ]]];

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->receivedHook($run->id, $chat, 'PreToolUse', [
            'tool_name' => 'Read',
            ...$shownTexts,
        ]);

        $this->assertSame([self::CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_the_closing_words_of_the_run_before_are_not_written_again_in_the_next_run(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'PreToolUse', [
            'tool_name' => 'Read',
            'journal_texts' => [[
                'id' => 'line-of-before',
                'text' => 'The report of the run before.',
                'secondsAgo' => 220,
            ]],
        ]);

        $this->stopWith($chat, self::CLOSING_WORDS);

        $this->assertSame([self::CLOSING_WORDS], $this->bodiesOfAgentIn($chat));
    }

    public function test_a_text_shown_before_the_driver_tells_of_it_is_written_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('shown-1', 0, "I look.\n"));

        $shownTexts = ['journal_texts' => [[
            'id' => 'line-1',
            'text' => 'I look.',
        ]]];

        $this->receivedHook($run->id, $chat, 'PreToolUse', $shownTexts);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $shownTexts);

        $this->assertSame(['I look.'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_turn_whose_last_words_began_before_a_message_of_someone_else_ends_above_it_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $piece = RunTextPieceData::new('last', 0, self::CLOSING_WORDS);

        $this->app->make(RunTextLog::class)->add($origin, $piece);

        $this->asActor(
            $chat->owner_id,
            fn () => $this->domain(InboxesApi::class)->send($chat->inbox_id, 'Thanks.'),
        );

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertSame(
            ['Rename the folder.', self::CLOSING_WORDS, 'Thanks.'],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    #[WritesRecords('a stack saved before the split of its root state')]
    public function test_a_stack_saved_before_the_split_keeps_the_words_it_wrote(): void
    {
        $chat = $this->chat();

        ActorFrame::query()->forActor($chat->agent_actor_id)->forTypes(['terminals.closing_words'])->delete();

        ActorFrame::query()->forActor($chat->agent_actor_id)->forTypes(['terminals.root'])->update([
            'data' => json_encode(['lastWrittenWords' => self::CLOSING_WORDS]),
        ]);

        $migration = require base_path('domain/Terminals/database/migrations/2026_12_24_140000_split_terminal_frames.php');

        $migration->up();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::CLOSING_WORDS]);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [OutsidersDomain::class, RemindersDomain::class];
    }

    /**
     * A chat in which the agent answered already in this turn.
     */
    private function answeredChat(): TerminalChat
    {
        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($chat->agent_actor_id, static fn () => $inboxes->send($chat->inbox_id, self::SENT_ANSWER));

        return $chat;
    }

    /**
     * Has the agent of the chat send the words with the message tool.
     *
     * @param  TerminalChat  $chat
     * @param  string  $words
     * @param  string  ...$questionId  the message it answers, when it answers one
     */
    private function answerWith(TerminalChat $chat, string $words, string ...$questionId): void
    {
        $repliesTo = Option::fromValue(array_first($questionId));

        $this->asActor(
            $chat->agent_actor_id,
            fn () => $this->domain(InboxesApi::class)->send($chat->inbox_id, $words, $repliesTo),
        );
    }

    /**
     * What the journal says to a stop with these closing words.
     */
    private function stopWith(TerminalChat $chat, string $words): HookResponse
    {
        return $this->receivedHook($chat->driver_run_id, $chat, 'Stop', ['last_assistant_message' => $words]);
    }

    /**
     * The bodies of the messages of the agent, the oldest first.
     *
     * @param  TerminalChat  $chat
     * @return list<string>
     */
    private function bodiesOfAgentIn(TerminalChat $chat): array
    {
        $own = array_filter(
            $this->messagesOf($chat),
            static fn (MessageContract $message): bool => $message->actorId === $chat->agent_actor_id,
        );

        return array_column($own, 'body');
    }

    /**
     * @return TerminalChat
     */
    private function chat(): TerminalChat
    {
        $run = $this->startedChat();

        return TerminalChat::query()->forRun($run->id)->firstOrFail();
    }

    /**
     * @param  TerminalChat  $chat
     * @return list<MessageContract>
     */
    private function messagesOf(TerminalChat $chat): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->first(20))
            ->values()
            ->all();
    }

    /**
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function hook(TerminalChat $chat, string $event, array $payload): void
    {
        $this->receivedHook($chat->driver_run_id, $chat, $event, $payload);
    }

    /**
     * Sends the hook call through the run, as the driver's request to the journal does.
     *
     * @param  string  $runId
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  ToolType  $type
     * @return HookResponse
     */
    private function receivedHook(
        string $runId,
        TerminalChat $chat,
        string $event,
        array $payload,
        ToolType $type = ToolType::Other,
    ): HookResponse {
        $toolName = Option::fromArraysValue($payload, 'tool_name')->filter(is_string(...));
        $call = new HookCall($event, $payload, $type, toolName: $toolName);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        return $this->asActor($agent, function () use ($runId, $call): HookResponse {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return $this->dispatch(new ReceiveHookCallCommand($runId, $call));
        });
    }

    /**
     * Starts a turn in the chat with a message another actor sent the agent, in an inbox of that actor.
     */
    private function startedByMessageOf(string $runId, TerminalChat $chat, Actor $asker, string $sharedId = ''): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $inboxId = $sharedId === '' ? $this->openInbox('Tests', $agent, $asker)->id : $sharedId;
        $question = $this->asActor($asker, static fn () => $inboxes->send($inboxId, 'Do the tests pass?'));

        $prompt = "[journal] [inbox={$inboxId}, message={$question->id}, from=Ada]\nDo the tests pass?";

        $this->receivedHook($runId, $chat, 'UserPromptSubmit', ['prompt' => $prompt]);

        $this->asActor($agent, static fn () => $inboxes->read([$inboxId], [$question->id => $question->version]));
    }

    /**
     * Has the agent write a line and then ask for a tool.
     */
    private function lineBeforeTool(string $runId, TerminalChat $chat, string $textId, string $words): void
    {
        $origin = DriverRun::query()->findOrFail($runId)->origin();

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new($textId, 0, $words));

        $this->receivedHook($runId, $chat, 'PreToolUse', []);
    }

    /**
     * Who each message of the chat was written for; empty for one written for nobody else.
     *
     * @param  TerminalChat  $chat
     * @return list<string>
     */
    private function writtenForIn(TerminalChat $chat): array
    {
        return array_map(
            static fn (MessageContract $message): string => $message->writtenForActorId->getOrElse(''),
            $this->messagesOf($chat),
        );
    }

    /**
     * A message of the owner in the chat that the agent has read.
     */
    private function askIn(TerminalChat $chat, string $words): MessageHeader
    {
        $inboxes = $this->domain(InboxesApi::class);
        $question = $this->asActor($chat->owner_id, static fn () => $inboxes->send($chat->inbox_id, $words));

        $this->asActor(
            $chat->agent_actor_id,
            static fn () => $inboxes->read([$chat->inbox_id], [$question->id => $question->version]),
        );

        return $question;
    }

    /**
     * The agent sends a report between the tool's request and finish.
     *
     * @param  string  $runId
     * @param  TerminalChat  $chat
     * @param  string  $to
     * @param  bool  $isRefused
     * @param  Option<string>  $repliesToMessageId
     */
    private function sendAnswer(
        string $runId,
        TerminalChat $chat,
        string $to,
        bool $isRefused = false,
        Option $repliesToMessageId = new None(),
    ): void {
        $payload = [
            'tool_name' => 'mcp__journal__messages_create',
            'tool_use_id' => (string) Str::ulid(),
            'tool_input' => ['to' => $to],
        ];

        $this->receivedHook($runId, $chat, 'PreToolUse', $payload, ToolType::Journal);

        $answered = $repliesToMessageId
            ->map(static fn (string $id): array => ['repliesToMessage' => $id])
            ->getOrElse([]);

        $this->asActor($chat->agent_actor_id, static function () use ($to, $isRefused, $answered): void {
            $response = JournalServer::tool(CreateMessageTool::class, [
                'to' => $to,
                'body' => 'A report.',
                ...$answered,
            ]);

            if ($isRefused) {
                $response->assertHasErrors();
            } else {
                $response->assertHasNoErrors();
            }
        });

        $this->receivedHook($runId, $chat, 'PostToolUse', $payload, ToolType::Journal);
    }
}
