<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\JournalActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateMessageCommand::class)]
final class CreateMessageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The most queries a message to an agent that is not in a turn asks, with all it sets off. It only goes down.
     */
    private const int MOST_QUERIES_OF_MESSAGE = 24;

    public function test_a_message_to_an_agent_asks_few_queries_and_nothing_about_guests_or_visitors(): void
    {
        Queue::fake();

        $user = $this->actor();
        $inbox = $this->inboxWith($user, $this->agentActor());
        $write = fn () => $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Paint it.')));

        $write();

        $queries = $this->questionsOf($write);

        $this->assertLessThanOrEqual(self::MOST_QUERIES_OF_MESSAGE, count($queries), implode("\n", $queries));
        $this->assertSame([], preg_grep('/journal_guests|remote_members|artifact_visitors/', $queries));
    }

    public function test_a_member_writes_numbered_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $this->recordEvents();

        $first = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('One')));
        $second = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Two')));

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame($writer->actorId(), $second->actorId);
        $this->assertRaised(MessageCreated::class, fn (MessageCreated $event) => $event->number === 2);

        $this->assertRaised(
            MessageCreated::class,
            static fn (MessageCreated $event): bool => $event->memberActorIds === [$writer->actorId()],
        );
    }

    public function test_the_same_words_stay_where_they_are_meant_twice(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent);
        $write = fn (string $body, Option $repliesTo = new None()): string => $this->dispatch(
            new CreateMessageCommand($inbox->id, CreateMessageData::new($body), repliesToMessageId: $repliesTo),
        )->id;
        $answer = fn (string $body, Option $repliesTo = new None()): string => $this->asActor(
            $agent,
            static fn (): string => $write($body, $repliesTo),
        );

        $first = $write('Is it in?');
        $second = $write('And the other?');
        $yes = $answer('Yes', new Some($first));
        $other = $answer('Yes', new Some($second));
        $write('Sure?');
        $write('Sure?');
        $again = $answer('Yes');

        $this->assertCount(3, array_unique([$yes, $other, $again]));
        $this->assertDatabaseCount('messages', 7);
        $this->assertSame($again, $answer(" Yes\r\n"));
        $this->assertDatabaseCount('messages', 7);
    }

    public function test_a_repeat_that_is_called_important_makes_the_standing_message_so(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent);
        $write = fn (string $body) => $this->asActor($agent, fn () => $this->dispatch(
            new CreateMessageCommand($inbox->id, CreateMessageData::new($body)),
        ));

        $first = $write('The disk is full.');
        $again = $write("![[Important]]\nThe disk is full.");

        $this->assertSame($first->id, $again->id);
        $this->assertDatabaseHas('messages', ['id' => $first->id, 'is_important' => true]);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_only_an_agent_calls_its_words_important_with_the_tag(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent);
        $data = CreateMessageData::new("![[Important]]\nThe disk is full.");

        $typed = $this->dispatch(new CreateMessageCommand($inbox->id, $data));

        $written = $this->asActor($agent, fn () => $this->dispatch(new CreateMessageCommand($inbox->id, $data)));

        $this->assertDatabaseHas('messages', [
            'id' => $typed->id,
            'body' => $data->body,
            'is_important' => false,
        ]);

        $this->assertDatabaseHas('messages', [
            'id' => $written->id,
            'body' => 'The disk is full.',
            'is_important' => true,
        ]);
    }

    public function test_narration_is_unread_for_nobody_unless_important_and_a_user_cannot_write_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $parent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent, $parent);
        $inboxes = $this->domain(InboxesApi::class);
        $copy = new Some(MessageCopy::narration());

        $typed = $inboxes->send($inbox->id, 'Typed', copy: $copy);
        $narrated = $this->asActor($agent, static fn () => $inboxes->send($inbox->id, 'On my way', copy: $copy));

        $this->assertDatabaseHas('messages', [
            'id' => $typed->id,
            'is_narration' => false,
        ]);

        $this->assertDatabaseHas('messages', [
            'id' => $narrated->id,
            'is_narration' => true,
        ]);

        $this->assertDatabaseMissing('awaited_readers', ['message_id' => $narrated->id]);

        $body = "![[Important]]\nThe disk is full.";
        $important = $this->asActor($agent, static fn () => $inboxes->send($inbox->id, $body, copy: $copy));

        $this->assertDatabaseHas('messages', [
            'id' => $important->id,
            'is_narration' => false,
        ]);

        foreach ([$user, $parent] as $reader) {
            $this->assertDatabaseHas('awaited_readers', [
                'message_id' => $important->id,
                'actor_id' => $reader->actorId(),
            ]);
        }
    }

    public function test_the_journal_writes_once_under_a_key_in_an_inbox_it_is_no_member_of(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $inboxes = $this->domain(InboxesApi::class);

        $body = 'A release is out.';
        $copy = new Some(MessageCopy::keyed('run-1', 1));
        $send = static fn (): string => $inboxes->send($inbox->id, $body, copy: $copy)->id;
        $first = $this->current()->actingAsJournal($send);
        $again = $this->current()->actingAsJournal($send);

        $this->assertSame($first, $again);
        $this->assertDatabaseCount('messages', 1);

        $this->assertDatabaseHas('messages', [
            'id' => $first,
            'actor_id' => JournalActor::ID,
        ]);
    }

    public function test_a_message_with_a_key_is_written_once_and_not_changed_afterwards(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $data = CreateMessageData::new('I look at the folder.');

        DB::enableQueryLog();

        $this->dispatch(new CreateMessageCommand($inbox->id, $data, sendKey: new Some('text-1'), sendRevision: 21));

        $queries = array_column(DB::getQueryLog(), 'query');

        $this->assertCount(1, preg_grep('/^insert into "messages"/', $queries));
        $this->assertSame([], preg_grep('/^update "messages"/', $queries));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'send_key' => 'text-1',
            'send_revision' => 21,
        ]);
    }

    public function test_a_message_that_arrives_late_stands_before_a_message_written_after_it(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $inboxes = $this->domain(InboxesApi::class);

        $later = $inboxes->send($inbox->id, 'The message the agent sent');
        $copy = new MessageCopy(writtenAt: new Some(now()->subMinute()));
        $earlier = $inboxes->send($inbox->id, 'What it wrote before', copy: new Some($copy));

        $this->assertSame([$earlier->id, $later->id], $this->orderIn($inbox->id));
    }

    public function test_a_message_that_arrives_late_stands_where_it_was_written_also_above_one_of_someone_else(): void
    {
        $writer = $this->actor();
        $reader = $this->agentActor();
        $inbox = $this->inboxWith($writer, $reader);
        $inboxes = $this->domain(InboxesApi::class);

        // All of it happens within one second, so what was saved first says nothing.
        $this->freezeSecond();

        $this->travel(100)->milliseconds();

        $copy = new MessageCopy(writtenAt: new Some(now()));

        $this->travel(500)->milliseconds();

        $question = $this->asActor($reader, static fn () => $inboxes->send($inbox->id, 'Will you make it?'));

        $this->travel(100)->milliseconds();

        $second = $this->asActor($reader, static fn () => $inboxes->send($inbox->id, 'And when?'));

        $late = $inboxes->send($inbox->id, 'What it wrote before', copy: new Some($copy));

        $this->assertSame([$late->id, $question->id, $second->id], $this->orderIn($inbox->id));
    }

    public function test_an_attachment_that_is_no_file_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        CreateMessageData::new('See this', files: ['notes.txt']);
    }

    public function test_a_body_with_a_key_is_refused_for_a_new_message_and_for_a_changed_one(): void
    {
        $key = 'ghp_'.str_repeat('a1B2', 6);

        $this->assertThrows(static fn () => CreateMessageData::new("Use {$key}"), ValidationException::class);
        $this->assertThrows(static fn () => UpdateMessageData::new("Use {$key}"), ValidationException::class);
    }

    public function test_an_actor_outside_the_inbox_writes_too(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith();

        $message = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Hi')));

        $this->assertSame($writer->actorId(), $message->actorId);
    }

    public function test_a_message_that_replies_on_purpose_answers_its_target_for_its_writer(): void
    {
        $asker = $this->actor();
        $writer = $this->newActor();
        $inbox = $this->inboxWith($asker, $writer);
        $question = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Why?')));

        $this->recordEvents();

        $data = CreateMessageData::new('Because');

        $reply = $this->asActor($writer, fn () => $this->dispatch(
            new CreateMessageCommand($inbox->id, $data, repliesToMessageId: new Some($question->id)),
        ));

        $this->assertDatabaseHas('message_receipts', [
            'message_id' => $question->id,
            'actor_id' => $writer->actorId(),
            'reply_id' => $reply->id,
        ]);

        $this->assertRaised(
            MessageCreated::class,
            fn (MessageCreated $event) => $event->repliesToMessageId->get() === $question->id,
        );
    }

    /**
     * The ids of the messages in the order they stand in the inbox.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function orderIn(string $inboxId): array
    {
        return Inbox::query()->findOrFail($inboxId)
            ->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }
}
