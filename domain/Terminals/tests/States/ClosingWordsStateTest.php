<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Domain\Memory\States\MemoryRootState;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\States\ClosingWordsState;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ClosingWordsState::class)]
final class ClosingWordsStateTest extends EngineTestCase
{
    use StartsTerminalChats;

    /**
     * The sample closing words.
     */
    private const string SAMPLE_CLOSING_WORDS = 'The folder is renamed.';

    public function test_the_closing_words_of_a_turn_become_the_agents_message_once(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::SAMPLE_CLOSING_WORDS, $messages[0]->body);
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

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $closing = array_filter(
            $this->messagesOf($chat),
            static fn ($message): bool => $message->body === self::SAMPLE_CLOSING_WORDS,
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
            fn () => $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]),
            RuntimeException::class,
        );

        $isFailing = false;

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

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

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        Event::assertDispatched(
            TurnReplyWritten::class,
            static fn (TurnReplyWritten $written): bool => $written->inboxId === $chat->inbox_id,
        );
    }

    public function test_everything_the_agent_showed_in_the_turn_stands_in_its_message_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $texts->add($origin, RunTextPieceData::new('first', 0, "I look at\n"));
        $texts->add($origin, RunTextPieceData::new('first', 1, 'the folder.'));
        $texts->add($origin, RunTextPieceData::new('last', 0, 'The folder is'));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);
        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Nothing left.']);

        $bodies = array_column($this->messagesOf($chat), 'body');

        $this->assertContains("I look at\nthe folder.\n\n".self::SAMPLE_CLOSING_WORDS, $bodies);
        $this->assertSame('Nothing left.', array_last($bodies));
    }

    public function test_what_the_agent_wrote_before_someone_elses_message_stands_before_it(): void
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
            "I look at the folder.\n\nIt is there.",
            'Call it notes.',
            'Now it is called notes.',
        ], array_column($this->messagesOf($chat), 'body'));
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

        $this->receivedHook($run->id, $chat, 'PreToolUse', ['agent_id' => 'child']);

        $this->assertCount(1, $this->messagesOf($chat));

        $this->receivedHook($run->id, $chat, 'PreToolUse', []);

        $this->asActor($chat->agent_actor_id, fn () => $inboxes->send($chat->inbox_id, 'It is there.'));

        $this->receivedHook($run->id, $chat, 'PreToolUse', []);

        $texts->add($origin, RunTextPieceData::new('last', 0, self::SAMPLE_CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame([
            'Rename the folder.',
            'I look at the folder.',
            'It is there.',
            self::SAMPLE_CLOSING_WORDS,
        ], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_text_the_driver_tells_of_with_a_tool_stands_before_it_once_and_the_same_closing_words_still_come(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $texts = $this->app->make(RunTextLog::class);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $told = ['journal_texts' => [['id' => 'line-1', 'text' => self::SAMPLE_CLOSING_WORDS]]];

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $told);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $told);

        $texts->add($origin, RunTextPieceData::new('shown-1', 0, 'The folder is '));

        $this->assertSame([], $texts->textsOf($origin));

        $texts->add($origin, RunTextPieceData::new('shown-1', 1, 'renamed.'));

        $this->receivedHook($run->id, $chat, 'PreToolUse', $told);

        $texts->add($origin, RunTextPieceData::new('shown-2', 0, self::SAMPLE_CLOSING_WORDS));

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame(
            ['Rename the folder.', self::SAMPLE_CLOSING_WORDS, self::SAMPLE_CLOSING_WORDS],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_words_that_only_close_an_answer_sent_with_a_tool_are_not_written(): void
    {
        $chat = $this->chat();
        $answer = ['tool_input' => ['to' => $chat->inbox_id]];

        $this->useTool($chat, 'mcp__journal__messages_create', ToolType::Journal, $answer);
        $this->useTool($chat, 'mcp__journal__memories_create', ToolType::Journal);
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'I replied in the journal.']);

        $this->assertSame([], $this->messagesOf($chat));

        $this->useTool($chat, 'mcp__journal__messages_create', ToolType::Journal, $answer);
        $this->useTool($chat, 'Bash', ToolType::Shell);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame([self::SAMPLE_CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_closing_words_shown_only_after_the_turn_ended_are_not_written_at_the_next_message(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $answer = ['tool_name' => 'mcp__journal__messages_create', 'tool_input' => ['to' => $chat->inbox_id]];

        $this->receivedHook($run->id, $chat, 'PostToolUse', $answer);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $shown = RunTextPieceData::new('shown', 0, self::SAMPLE_CLOSING_WORDS);
        $this->app->make(RunTextLog::class)->add($origin, $shown);

        $before = count($this->messagesOf($chat));
        $this->domain(InboxesApi::class)->send($chat->inbox_id, 'And the other folder?');

        $this->assertSame(
            ['And the other folder?'],
            array_column(array_slice($this->messagesOf($chat), $before), 'body'),
        );
    }

    public function test_a_message_to_another_agent_leaves_the_closing_words(): void
    {
        $chat = $this->chat();

        $this->useTool($chat, 'mcp__journal__messages_create', ToolType::Journal, ['tool_input' => ['to' => 'agent:7']]);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame([self::SAMPLE_CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_an_answer_that_could_not_be_sent_leaves_the_closing_words(): void
    {
        $chat = $this->chat();
        $payload = ['tool_input' => ['to' => $chat->inbox_id]];
        $toolName = new Some('mcp__journal__messages_create');
        $call = new HookCall('PostToolUse', $payload, ToolType::Journal, toolName: $toolName, isFailedTool: true);

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame([self::SAMPLE_CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_what_an_agent_closes_with_after_a_question_of_another_agent_answers_that_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->newActor();
        $shared = $inboxes->create(label: 'Tests', members: [$agent, $other]);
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

    public function test_the_answer_goes_to_the_question_the_turn_was_started_for_not_a_newer_one_read_since(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $first = $this->newActor();
        $second = $this->newActor();
        $asking = $inboxes->create(label: 'Tests', members: [$agent, $first]);
        $other = $inboxes->create(label: 'Docs', members: [$agent, $second]);
        $question = $this->asActor($first, static fn () => $inboxes->send($asking->id, 'Do the tests pass?'));
        $later = $this->asActor($second, static fn () => $inboxes->send($other->id, 'Are the docs done?'));

        $prompt = JournalPrompt::of("[inbox={$asking->id}, message={$question->id}, from=Ada]\n\nDo the tests pass?");
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => $prompt]);
        $inboxIds = [$asking->id, $other->id];
        $versions = [$question->id => $question->version, $later->id => $later->version];
        $this->asActor($agent, static fn () => $inboxes->read($inboxIds, $versions));
        $this->hook($chat, 'Stop', ['last_assistant_message' => 'All of them.']);

        $answer = $inboxes->findMessages(MessageFilters::inInbox($asking->id)->withQuoteAndFiles()->last(1))->first();
        $inOther = $inboxes->findMessages(MessageFilters::inInbox($other->id)->last(5))->pluck('body')->all();

        $this->assertSame('All of them.', $answer->body);
        $this->assertSame($question->id, $answer->quotedMessage()->get()->id);
        $this->assertSame(['Are the docs done?'], $inOther);
    }

    public function test_an_answer_to_another_agent_arrives_also_when_the_stop_is_refused(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $other = $this->newActor();
        $shared = $inboxes->create(label: 'Tests', members: [$agent, $other]);
        $question = $this->asActor($other, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => '']);
        $this->asActor($agent, static fn () => $inboxes->read([$shared->id], [$question->id => $question->version]));
        $refused = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'All of them.']);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => '']);

        $answers = $inboxes->findMessages(MessageFilters::inInbox($shared->id)->first(5));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(['Do the tests pass?', 'All of them.'], $answers->pluck('body')->values()->all());
    }

    public function test_the_words_of_a_refused_stop_stand_before_those_of_the_stop_after_it(): void
    {
        $this->dispatch(new UpdateSettingCommand(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 0));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);
        $refused = $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'It is renamed.']);
        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => 'Logged it.']);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(
            ['Rename the folder.', "It is renamed.\n\nLogged it."],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_closing_words_the_driver_tells_of_again_in_the_next_turn_are_not_written_twice(): void
    {
        $chat = $this->chat();
        $run = $this->workInRun(
            $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id),
            $chat->inbox_id,
        );

        $told = ['journal_texts' => [['id' => 'line-1', 'text' => self::SAMPLE_CLOSING_WORDS]]];

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);
        $this->receivedHook($run->id, $chat, 'PreToolUse', ['tool_name' => 'Read', ...$told]);

        $this->assertSame([self::SAMPLE_CLOSING_WORDS], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_text_shown_before_the_driver_tells_of_it_is_written_once(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('shown-1', 0, "I look.\n"));

        $told = ['journal_texts' => [['id' => 'line-1', 'text' => 'I look.']]];

        $this->receivedHook($run->id, $chat, 'PreToolUse', $told);
        $this->receivedHook($run->id, $chat, 'PreToolUse', $told);

        $this->assertSame(['I look.'], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_turn_whose_last_words_stand_in_a_message_already_writes_nothing_more(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => 'Rename the folder.']);

        $piece = RunTextPieceData::new('last', 0, self::SAMPLE_CLOSING_WORDS);

        $this->app->make(RunTextLog::class)->add($origin, $piece);

        $this->asActor(
            $chat->owner_id,
            fn () => $this->domain(InboxesApi::class)->send($chat->inbox_id, 'Thanks.'),
        );

        $this->receivedHook($run->id, $chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertSame(
            ['Rename the folder.', self::SAMPLE_CLOSING_WORDS, 'Thanks.'],
            array_column($this->messagesOf($chat), 'body'),
        );
    }

    public function test_a_stack_saved_before_the_split_keeps_the_words_it_wrote(): void
    {
        $chat = $this->chat();

        ActorFrame::query()->forActor($chat->agent_actor_id)->forTypes(['terminals.closing_words'])->delete();

        ActorFrame::query()->forActor($chat->agent_actor_id)->forTypes(['terminals.root'])->update([
            'data' => json_encode(['lastWrittenWords' => self::SAMPLE_CLOSING_WORDS]),
        ]);

        $migration = require base_path('domain/Terminals/database/migrations/2026_12_24_140000_split_terminal_frames.php');

        $migration->up();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $this->assertCount(0, $this->messagesOf($chat));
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
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }

    /**
     * Sends the hook call through the run, as the driver's request to the journal does.
     *
     * @param  string  $runId
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function receivedHook(string $runId, TerminalChat $chat, string $event, array $payload): HookResponse
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        return $this->asActor($agent, function () use ($runId, $call): HookResponse {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return $this->dispatch(new ReceiveHookCallCommand($runId, $call));
        });
    }

    /**
     * The agent used the tool.
     *
     * @param  TerminalChat  $chat
     * @param  string  $name
     * @param  ToolType  $type
     * @param  array<string, mixed>  $payload
     */
    private function useTool(TerminalChat $chat, string $name, ToolType $type, array $payload = []): void
    {
        $call = new HookCall('PostToolUse', $payload, $type, toolName: new Some($name), shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }
}
