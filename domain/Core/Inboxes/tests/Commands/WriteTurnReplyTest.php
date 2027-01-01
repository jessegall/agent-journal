<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\GuardsAgentMessages;
use Domain\Core\Inboxes\Tests\Support\RefusingGuard;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteTurnReplyCommand::class)]
final class WriteTurnReplyTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use GuardsAgentMessages;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The agent's run in each inbox, by the inbox's id.
     *
     * @var array<string, DriverRun>
     */
    private array $runs = [];

    /**
     * The most queries the write of words without a reply command takes.
     */
    /**
     * The queries of an answer without a command; what a turn counts for besides its chat is a read of its own table.
     */
    private const int MOST_QUERIES = 21;

    /**
     * An answer given with the reply command.
     */
    private const string REPLY = "Yes.\n\n  Kept as written. ";

    public function test_a_turn_s_reply_answers_the_message_it_was_given(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(2);

        $this->recordEvents();

        $reply = $this->finishWith($inbox, $agent, 'Done', $questionIds[1]);

        $this->assertSame($questionIds[1], $reply->repliesToMessageId->get());

        $this->assertDatabaseHas('message_receipts', [
            'message_id' => $questionIds[1],
            'actor_id' => $agent->actorId(),
            'reply_id' => $reply->id,
        ]);

        $this->assertRaised(TurnReplyWritten::class, fn (TurnReplyWritten $event) => $event->messageId === $reply->id);
    }

    public function test_final_words_with_the_reply_command_reply_to_the_message_they_name(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $words = $this->commandFor($inbox->id, $first->id).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words);

        $this->assertSame($questionIds[0], $reply->repliesToMessageId->get());
        $this->assertSame(self::REPLY, $reply->body);
    }

    public function test_a_refused_reply_is_written_nowhere_and_the_turns_own_words_still_are(): void
    {
        [$inbox, $agent] = $this->agentWithQuestions(1, $this->agentActor());
        [$other, , $secondIds] = $this->agentWithQuestions(1, $agent);
        $this->guardMessagesWith(new RefusingGuard([$other->id]));

        $target = $this->messageOf($other->id, $secondIds[0]);
        $words = "Done.\n\n".$this->commandFor($other->id, $target->id).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words);

        $this->assertSame($inbox->id, $reply->inboxId);
        $this->assertSame('Done.', trim($reply->body));
        $this->assertDatabaseMissing('messages', ['inbox_id' => $other->id, 'body' => self::REPLY]);
    }

    public function test_a_turn_of_which_everything_is_refused_is_refused(): void
    {
        [$inbox, $agent] = $this->agentWithQuestions(1, $this->agentActor());
        $this->guardMessagesWith(new RefusingGuard([$inbox->id]));

        $this->expectException(InboxRefused::class);

        $this->finishWith($inbox, $agent, 'Done.');
    }

    public function test_the_reply_command_answers_a_message_of_another_chat_and_the_turn_s_chat_gets_no_copy(): void
    {
        [$inbox, $agent] = $this->agentWithQuestions(1);
        [$other, , $secondIds] = $this->agentWithQuestions(1, $agent);

        $target = $this->messageOf($other->id, $secondIds[0]);
        $words = $this->commandFor($other->id, $target->id).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words);

        $this->assertSame($other->id, $reply->inboxId);

        $this->assertDatabaseMissing('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agent->actorId(),
        ]);
    }

    public function test_a_later_turn_about_another_chat_answers_a_message_the_agent_replied_to_before_once_more(): void
    {
        [$inbox, $agent] = $this->agentWithQuestions(1);
        [$other, , $requestIds] = $this->agentWithQuestions(1, $agent);

        $request = $this->messageOf($other->id, $requestIds[0]);

        $replyTo = new Some($request->id);

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($other->id, 'Later.', $replyTo));

        $this->travel(1)->minutes();

        $words = $this->commandFor($other->id, $request->id).self::REPLY;
        $reply = $this->finishWith($inbox, $agent, $words);

        $this->assertSame($other->id, $reply->inboxId);
        $this->assertSame(self::REPLY, $reply->body);
    }

    public function test_the_reply_command_is_dropped_when_it_repeats_the_reply_the_agent_gave(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $target = $this->messageOf($inbox->id, $questionIds[0]);
        $data = CreateMessageData::new(self::REPLY);

        $this->runOf($inbox, $agent);

        $this->travel(1)->minutes();

        $answer = new CreateMessageCommand($inbox->id, $data, repliesToMessageId: new Some($target->id));
        $firstReply = $this->asActor($agent, fn () => $this->dispatch($answer));

        $this->recordEvents();

        $words = $this->commandFor($inbox->id, $target->id).self::REPLY;
        $reply = $this->finishWith($inbox, $agent, $words, $target->id);

        $this->assertSame($firstReply->id, $reply->id);
        $this->assertDatabaseCount('messages', 2);

        $this->assertRaised(
            TaggedReplyDropped::class,
            fn (TaggedReplyDropped $event) => $event->writerId === $agent->actorId(),
        );
    }

    public function test_a_command_for_a_message_the_agent_replied_to_adds_a_second_message(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $words = $this->commandFor($inbox->id, $questionIds[0]);

        $this->finishWith($inbox, $agent, "{$words}First.");
        $this->finishWith($inbox, $agent, "{$words}Second.");

        $this->assertSame(['Q1', 'First.', 'Second.'], $this->bodiesIn($inbox->id));
    }

    public function test_a_command_for_an_inbox_the_agent_is_no_member_of_stays_words_of_the_turn(): void
    {
        $this->actor();

        [$inbox, $agent] = $this->agentWithQuestions(1, $this->agentActor());
        [$closed, , $closedIds] = $this->agentWithQuestions(1);

        $words = $this->commandFor($closed->id, $closedIds[0]).'Not mine.';

        $this->finishWith($inbox, $agent, $words);

        $this->assertSame(['Q1'], $this->bodiesIn($closed->id));
        $this->assertContains('Not mine.', $this->bodiesIn($inbox->id));
    }

    public function test_a_command_with_a_message_of_another_inbox_stays_words_of_the_turn(): void
    {
        [$inbox, $agent] = $this->agentWithQuestions(1);
        [$other] = $this->agentWithQuestions(1, $agent);
        [, , $elsewhereIds] = $this->agentWithQuestions(1, $agent);

        $words = $this->commandFor($other->id, $elsewhereIds[0]).'Lost.';

        $this->finishWith($inbox, $agent, $words);

        $this->assertSame(['Q1'], $this->bodiesIn($other->id));
        $this->assertSame(['Q1', 'Lost.'], $this->bodiesIn($inbox->id));
    }

    public function test_an_answer_without_a_command_takes_no_more_queries_than_before_tags(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $this->runOf($inbox, $agent);

        $queries = $this->questionsOf(fn () => $this->finishWith($inbox, $agent, 'Done', $questionIds[0]));

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($queries));
    }

    public function test_named_replies_read_targets_and_prior_replies_in_batches(): void
    {
        [$inbox, $agent, $ids] = $this->agentWithQuestions(11);
        $this->runOf($inbox, $agent);
        $one = $this->commandFor($inbox->id, $ids[0]).'One.';
        $many = '';

        foreach (array_slice($ids, 1) as $id) {
            $many .= $this->commandFor($inbox->id, $id)."Answer.\n![end]\n";
        }

        $first = $this->questionsOf(fn () => $this->finishWith($inbox, $agent, $one));
        $several = $this->questionsOf(fn () => $this->finishWith($inbox, $agent, $many));

        foreach (['"messages"."id" in (' => 1, '"replies_to_message_id" in (' => 2] as $condition => $count) {
            $matching = static fn (array $queries): array => array_filter(
                $queries,
                static fn (string $sql): bool => str_starts_with($sql, 'select') && str_contains($sql, $condition),
            );

            $this->assertCount($count, $matching($first));
            $this->assertCount($count, $matching($several));
        }
    }

    public function test_a_turn_that_is_not_known_and_was_given_no_message_still_writes_its_answer(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $target = $this->messageOf($inbox->id, $questionIds[0]);

        $this->finishWith($inbox, $agent, 'Still waiting.');

        $data = CreateMessageData::new($this->commandFor($inbox->id, $target->id).self::REPLY);
        $command = new WriteTurnReplyCommand($inbox->id, $this->runOf($inbox, $agent)->id, $data);
        $reply = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->assertSame(self::REPLY, $reply->body);
        $this->assertDatabaseCount('messages', 3);
    }

    public function test_the_files_of_the_final_words_come_with_the_turn_s_reply(): void
    {
        Storage::fake('uploads');

        [$inbox, $agent] = $this->agentWithQuestions(1);

        $file = UploadedFile::fake()->create('chart.png', 1);
        $reply = $this->finishWith($inbox, $agent, 'Here it is.', files: [$file]);

        $this->assertDatabaseHas('uploads', [
            'message_id' => $reply->id,
            'name' => 'chart.png',
        ]);
    }

    public function test_words_before_a_command_on_a_later_line_are_the_turn_s_reply_and_the_command_answers_its_message(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $lead = "Your second message came through.\n\n";
        $words = $lead.$this->commandFor($inbox->id, $first->id).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words);

        $this->assertSame($lead, $reply->body);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => self::REPLY,
            'replies_to_message_id' => $questionIds[0],
        ]);
    }

    public function test_words_before_a_command_for_the_message_the_turn_answers_are_one_reply_with_it(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $words = "I look it up.\n\n".$this->commandFor($inbox->id, $questionIds[0]).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words, $questionIds[0]);

        $this->assertSame("I look it up.\n\n".self::REPLY, $reply->body);
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_a_command_for_a_message_that_is_not_there_gives_the_turn_s_reply_only_its_words(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(1);

        $words = $this->commandFor($inbox->id, Str::ulid()->toBase32()).self::REPLY;
        $reply = $this->finishWith($inbox, $agent, $words, $questionIds[0]);

        $this->assertSame($questionIds[0], $reply->repliesToMessageId->get());
        $this->assertSame(self::REPLY, $reply->body);
    }

    public function test_the_command_without_its_bang_stays_the_turn_s_ordinary_reply(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentWithQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $words = substr($this->commandFor($inbox->id, $first->id), 1).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words, $questionIds[1]);

        $this->assertSame($questionIds[1], $reply->repliesToMessageId->get());
        $this->assertSame($words, $reply->body);
    }

    public function test_a_command_without_a_message_writes_a_new_message_where_the_agent_may_write(): void
    {
        $this->actor();

        [$inbox, $agent] = $this->agentWithQuestions(1, $this->agentActor());
        [$other] = $this->agentWithQuestions(1, $agent);
        [$closed] = $this->agentWithQuestions(1);

        $words = "![reply:inbox={$other->id}] For there.\n![end]\n![reply:inbox={$closed->id}] Not mine.";

        $this->finishWith($inbox, $agent, $words);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $other->id,
            'body' => 'For there.',
            'replies_to_message_id' => null,
        ]);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => 'Not mine.',
        ]);
        $this->assertDatabaseMissing('messages', [
            'inbox_id' => $closed->id,
            'body' => 'Not mine.',
        ]);
    }

    /**
     * @param  string  $inboxId
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->first(20))
            ->pluck('body')
            ->values()
            ->all();
    }

    /**
     * An inbox where another member asked the agent questions, with their ids, oldest first.
     *
     * @param  int  $count
     * @param  Actor|null  $agent  the agent of an earlier inbox, or none for a new one
     * @return array{InboxResource, Actor, list<string>}
     */
    private function agentWithQuestions(int $count, Actor|null $agent = null): array
    {
        $asker = $this->actor();
        $agent ??= $this->newActor();
        $inbox = $this->inboxWith($asker, $agent);
        $messageIds = [];

        foreach (range(1, $count) as $number) {
            $messageIds[] = $this->dispatch(
                new CreateMessageCommand($inbox->id, CreateMessageData::new("Q{$number}")),
            )->id;
        }

        return [$inbox, $agent, $messageIds];
    }

    /**
     * The reply command naming the message, with the space that ends it.
     */
    private function commandFor(string $inboxId, string $messageId): string
    {
        return "![reply:inbox={$inboxId},message={$messageId}] ";
    }

    /**
     * Writes the agent's final words that end the turn.
     *
     * @param  InboxResource  $inbox
     * @param  Actor  $agent
     * @param  string  $words
     * @param  string|null  $givenId  the message the turn was given; none for a turn about something else
     * @param  list<UploadedFile>  $files
     * @return MessageResource
     */
    private function finishWith(
        InboxResource $inbox,
        Actor $agent,
        string $words,
        string|null $givenId = null,
        array $files = [],
    ): MessageResource {
        $runId = $this->runOf($inbox, $agent)->id;

        $command = new WriteTurnReplyCommand(
            $inbox->id,
            $runId,
            CreateMessageData::new($words, files: $files),
            repliesToMessageId: Option::fromValue($givenId),
        );

        return $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The message of the inbox, read through its inbox.
     */
    private function messageOf(string $inboxId, string $messageId): Message
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getMessage($messageId);
    }

    /**
     * The agent's one run in the inbox, started the first time it is asked for.
     */
    private function runOf(InboxResource $inbox, Actor $agent): DriverRun
    {
        return $this->runs[$inbox->id] ??= $this->workInRun($agent, $inbox->id);
    }
}
