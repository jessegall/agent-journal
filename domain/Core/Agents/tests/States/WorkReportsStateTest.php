<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\WorkReportsState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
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

    public function test_only_a_message_that_answers_the_parent_is_quoted_as_the_answer(): void
    {
        $this->replaceTranslations('agents', [
            'prompts.started_agent_words' => 'progress=:message',
            'prompts.unnamed_started_agent_words' => 'progress=:message',
            'prompts.started_agent_answer' => 'answer=:message',
            'prompts.unnamed_started_agent_answer' => 'answer=:message',
        ]);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $answer = new CreateMessageCommand($inboxId, CreateMessageData::new(self::REPLY), new Some($briefId));

        $this->openRun($parent, self::INBOX_ID);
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
    public function test_a_page_of_deleted_answers_is_let_go_whole_so_the_next_one_is_reached(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $messageIds = [];

        foreach (range(1, 26) as $number) {
            $messageIds[] = $this->asActor($child, fn (): string => $this->write($inboxId, "Answer {$number}."));
        }

        DB::table('messages')->whereIn('id', array_slice($messageIds, 0, 25))->delete();

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringNotContainsString('Answer', $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertStringContainsString('Answer 26.', $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    #[TimeLimit(seconds: 10, reason: 'A subagent writes 26 messages, one more than the parent is quoted at once.')]
    public function test_26_answers_come_as_the_oldest_25_in_order_and_then_the_last(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        foreach (range(1, 26) as $number) {
            $this->asActor($child, fn (): string => $this->write($inboxId, "Answer {$number}."));
        }

        $this->openRun($parent, '7');

        $first = $this->toolRequestOf($parent)->context->getOrElse('');
        $second = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertLessThan(strpos($first, 'Answer 25.'), strpos($first, 'Answer 1.'));
        $this->assertStringNotContainsString('Answer 26.', $first);
        $this->assertStringContainsString('Answer 26.', $second);
        $this->assertStringNotContainsString('Answer 25.', $second);
    }

    public function test_long_answers_come_with_their_start_and_as_many_at_once_as_a_driver_passes_on(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        foreach (['a', 'b', 'c'] as $letter) {
            $this->asActor($child, fn (): string => $this->write($inboxId, str_repeat($letter, 9_000)));
        }

        $this->openRun($parent, '7');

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
