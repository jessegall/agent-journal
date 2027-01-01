<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\WorkReportsState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\ReplacesTestTranslations;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject(WorkReportsState::class)]
final class WorkReportsStateTest extends EngineTestCase
{
    use ReplacesTestTranslations;
    use SeedsAssignments;

    private const string INBOX_ID = '7';

    private const string REPLY = 'The routes are fine.';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_reply_is_quoted_once_in_a_turn_about_the_subject_and_marked_read(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $replyId = $this->asActor($child, fn (): string => $this->write($inboxId, self::REPLY));

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertStringNotContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));

        $this->assertDatabaseHas('message_readers', [
            'message_id' => $replyId,
            'actor_id' => $parent->actorId(),
        ]);
    }

    public function test_narration_is_never_quoted_also_from_a_child_of_a_child(): void
    {
        [, $child] = $this->assignedFamily();

        $grandchild = $this->childOf($child);
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $inboxes->findFirst(InboxFilters::forActor($grandchild))->get()->id;
        $copy = new Some(MessageCopy::narration());

        $this->asActor($grandchild, static fn () => $inboxes->send($inboxId, 'I open the routes.', copy: $copy));
        $this->openRun($child, self::INBOX_ID);

        $words = $this->toolRequestOf($child)->context->getOrElse('');

        $this->assertStringNotContainsString('I open the routes.', $words);

        $this->asActor($grandchild, fn (): string => $this->write($inboxId, self::REPLY));

        $quoted = $this->toolRequestOf($child)->context->getOrElse('');

        $this->assertStringContainsString(self::REPLY, $quoted);
        $this->assertStringNotContainsString('I open the routes.', $quoted);
    }

    public function test_only_a_message_that_answers_the_parent_is_quoted_as_the_answer(): void
    {
        $this->replaceTranslations('agents', [
            'prompts.started_agent_words' => 'progress=:message',
            'prompts.unnamed_started_agent_words' => 'progress=:message',
            'prompts.started_agent_answer' => 'answer=:message',
            'prompts.unnamed_started_agent_answer' => 'answer=:message',
        ]);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $data = CreateMessageData::new(self::REPLY);
        $answer = new CreateMessageCommand($inboxId, $data, repliesToMessageId: new Some($briefId));

        $this->openRun($parent, self::INBOX_ID, DriverRunType::Turn);
        $progressId = $this->asActor($child, fn (): string => $this->write($inboxId, 'I read the routes first.'));

        $words = $this->toolRequestOf($parent)->context->getOrElse('');

        $reply = $this->asActor($child, fn () => $this->dispatch($answer));

        $this->assertStringContainsString("progress={$progressId}", $words);
        $this->assertStringNotContainsString("answer={$progressId}", $words);
        $this->assertStringContainsString("answer={$reply->id}", $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_a_turn_about_another_subject_quotes_nothing_and_the_reply_waits(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, self::REPLY));
        $this->openRun($parent, '8');

        $this->assertStringNotContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_a_reply_the_parent_read_itself_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $replyId = $this->asActor($child, fn (): string => $this->write($inboxId, self::REPLY));

        $inboxes = $this->domain(InboxesApi::class);
        $reply = $inboxes->findMessageById($replyId)->get();
        $this->asActor($parent, fn () => $inboxes->read([$inboxId], [$replyId => $reply->version]));
        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringNotContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    #[WritesRecords('a read the state is not told of, as when it came first')]
    public function test_a_reply_read_before_it_was_noted_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $replyId = $this->asActor($child, fn (): string => $this->write($inboxId, self::REPLY));

        // The state is not told of this read, as when the message was shown before the state noted it.
        DB::table('message_readers')->insert([
            'id' => (string) Str::ulid(),
            'message_id' => $replyId,
            'actor_id' => $parent->actorId(),
            'created_at' => now(),
        ]);
        DB::table('awaited_readers')->where('message_id', $replyId)->delete();

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringNotContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_a_reply_in_an_inbox_the_parent_left_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, self::REPLY));

        $this->dispatch(new RemoveInboxMemberCommand($inboxId, $parent->actorId()));

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringNotContainsString(self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    #[TimeLimit(seconds: 10, reason: 'A subagent writes 26 messages, one more than the parent is quoted at once.')]
    #[WritesRecords('messages that went without a word to the state')]
    public function test_words_that_were_deleted_are_let_go_and_what_is_left_is_told(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $messageIds = [];

        foreach (range(1, 3) as $number) {
            $messageIds[] = $this->asActor($child, fn (): string => $this->write($inboxId, "Words {$number}."));
        }

        DB::table('messages')->whereIn('id', [$messageIds[0], $messageIds[2]])->delete();

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringContainsString('Words 2.', $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertStringNotContainsString('Words', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_what_a_child_writes_on_the_way_comes_as_one_text_with_its_last_words_and_their_number(): void
    {
        $this->replaceTranslations('agents', ['prompts.started_agent_words' => 'told=:count :body']);

        [$parent, $child, $inboxId] = $this->assignedFamily();

        foreach (range(1, 5) as $number) {
            $this->asActor($child, fn (): string => $this->write($inboxId, "Words {$number}."));
        }

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringEndsWith('told=5 Words 5.', $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertSame('', $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertDatabaseCount('message_readers', 5);
    }

    public function test_a_lone_word_that_adds_nothing_is_never_quoted_and_a_report_after_it_still_is(): void
    {
        $this->replaceTranslations('agents', ['prompts.started_agent_words' => 'told=:count :body']);

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Done.'));
        $this->openRun($parent, self::INBOX_ID);

        $this->assertSame('', $this->toolRequestOf($parent)->context->getOrElse(''));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The report.'));

        $this->assertStringEndsWith('told=1 The report.', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_words_given_before_newer_ones_came_are_let_go_and_not_counted_again(): void
    {
        $this->replaceTranslations('agents', ['prompts.started_agent_words' => 'told=:count :body']);

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $first = $this->asActor($child, fn (): string => $this->write($inboxId, 'Words 1.'));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Words 2.'));
        $this->openRun($parent, self::INBOX_ID);

        // The agent was given the words of the first message by its card, before the second one was written.
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'))
            ->withGivenResponse(["{$first}@1"]);

        $this->asActor(
            $parent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($parent->actorId(), $call)),
        );

        $this->assertStringEndsWith('told=1 Words 2.', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_a_question_of_a_child_reaches_its_parent_whole_whatever_it_writes_after_it(): void
    {
        $this->replaceTranslations('agents', [
            'prompts.started_agent_question' => 'asks=:body',
            'prompts.started_agent_answer' => 'answer=:body',
        ]);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($parent, self::INBOX_ID, DriverRunType::Turn);

        $asking = new Some(new MessageCopy(requestsAnswer: true));

        $this->asActor($child, function () use ($inboxId, $briefId, $asking): void {
            $this->write($inboxId, 'Words 1.');
            $this->domain(InboxesApi::class)->send($inboxId, 'May I delete the old table?', copy: $asking);
            $this->write($inboxId, 'Words 2.');
            $this->answer($inboxId, $briefId, self::REPLY);
        });

        $told = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertStringContainsString('asks=May I delete the old table?', $told);
        $this->assertStringContainsString('answer='.self::REPLY, $told);
        $this->assertSame('', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_an_answer_takes_the_place_of_the_words_before_it(): void
    {
        $this->replaceTranslations('agents', ['prompts.started_agent_answer' => 'answer=:body']);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($parent, self::INBOX_ID, DriverRunType::Turn);

        $this->asActor($child, function () use ($inboxId, $briefId): void {
            $this->write($inboxId, 'I read the routes first.');
            $this->answer($inboxId, $briefId, self::REPLY);
        });

        $this->assertStringEndsWith('answer='.self::REPLY, $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertSame('', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_an_answer_of_a_child_reaches_an_agent_in_a_terminal_once(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($parent, self::INBOX_ID);

        $this->asActor($child, fn () => $this->answer($inboxId, $briefId, self::REPLY));

        $given = $this->toolRequestOf($parent)->context->getOrElse('').$this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertSame(1, substr_count($given, self::REPLY));
    }

    public function test_long_answers_come_with_their_start_and_as_many_at_once_as_a_driver_passes_on(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        foreach (['a', 'b', 'c'] as $letter) {
            $this->asActor($child, fn () => $this->answer($inboxId, $briefId, str_repeat($letter, 9_000)));
        }

        $this->openRun($parent, self::INBOX_ID, DriverRunType::Turn);

        $answers = [$this->contextOfPrompt($parent), $this->contextOfPrompt($parent), $this->contextOfPrompt($parent)];

        foreach (['a', 'b', 'c'] as $place => $letter) {
            $this->assertLessThan(10_000, strlen($answers[$place]));
            $this->assertSame([$place], array_keys(array_filter(
                $answers,
                static fn (string $answer): bool => str_contains($answer, str_repeat($letter, 4_000)),
            )));
        }
    }

    /**
     * Answers the message in the inbox as whoever acts.
     */
    private function answer(string $inboxId, string $messageId, string $body): void
    {
        $data = CreateMessageData::new($body);

        $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: new Some($messageId)));
    }

    /**
     * What the agent reads with a prompt.
     */
    private function contextOfPrompt(Actor $agent): string
    {
        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Go on.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $command = new ListenHookCommand($agent->actorId(), $call);

        return $this->asActor($agent, fn (): HookResponse => $this->dispatch($command))->context->getOrElse('');
    }
}
