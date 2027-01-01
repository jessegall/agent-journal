<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageFilters::class)]
final class MessageFiltersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_the_last_messages_across_inboxes_apply_the_filter_before_the_limit(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->actor();
        $other = $this->newActor();
        $first = $this->inboxWith($writer, $other);
        $second = $this->inboxWith($writer, $other);
        $wanted = $inboxes->send($first->id, 'Earlier');

        $this->asActor($other, function () use ($inboxes, $first, $second): void {
            foreach (range(1, 3) as $number) {
                $inboxes->send($first->id, "Other {$number}");
                $inboxes->send($second->id, "Other {$number}");
            }
        });

        $filters = MessageFilters::inInbox([$first->id, $second->id])->writtenBy($writer)->last(1);

        $this->assertSame([$wanted->id], $inboxes->findMessages($filters)->keys()->all());
    }

    #[WritesRecords('more inboxes than a test has time to open')]
    public function test_newest_messages_across_many_inboxes_read_a_bounded_number(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->newActor();
        $inbox = $this->inboxWith($writer);
        $this->fillInbox($inbox->id, $writer, 1);
        $ids = array_map(
            static fn (int $number): string => str_pad((string) $number, 26, 'c', STR_PAD_LEFT),
            range(1, 1400),
        );

        DB::statement('set local session_replication_role = replica');
        DB::statement(<<<'SQL'
            insert into messages
            select (jsonb_populate_record(null::messages, to_jsonb(messages) || jsonb_build_object(
                'id', lpad((n * 10 + item)::text, 26, 'd'), 'inbox_id', lpad(n::text, 26, 'c'), 'number', item
            ))).*
            from messages, generate_series(1, 1400) as n, lateral generate_series(1, 1 + n % 5) as item
            where inbox_id = ?
            SQL, [$inbox->id]);
        DB::statement('set local session_replication_role = default');
        DB::statement('analyze messages');
        $filters = MessageFilters::inInbox($ids)->last(50);

        $read = $this->recordsReadFrom('messages', function () use ($inboxes, $filters): void {
            $this->assertCount(50, $inboxes->findMessages($filters, new MessageHeaders()));
        });

        $this->assertLessThan(5000, $read);
    }

    #[WritesRecords('more unrelated messages than a test has time to send')]
    public function test_newest_messages_of_quiet_inboxes_skip_newer_messages_elsewhere(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->newActor();
        $reader = $this->actor();
        $first = $this->inboxWith($writer, $reader);
        $second = $this->inboxWith($writer, $reader);
        $other = $this->inboxWith($writer);
        $this->fillInboxReadBy($first->id, $writer, $reader, 50, 0);
        $this->fillInboxReadBy($second->id, $writer, $reader, 50, 0);
        $this->travel(1)->seconds();
        DB::statement(<<<'SQL'
            insert into messages (id, inbox_id, actor_id, number, body, created_at, updated_at)
            select lpad(n::text, 26, 'b'), ?, ?, n, 'other', now() + interval '1 second', now()
            from generate_series(1, 20000) as n
            SQL, [$other->id, $writer->actorId()]);
        $filters = MessageFilters::inInbox([$first->id, $second->id])->last(50);

        $read = $this->recordsReadFrom('messages', function () use ($inboxes, $filters): void {
            $this->assertCount(50, $inboxes->findMessages($filters, new MessageHeaders()));
        });

        $this->assertLessThan(5000, $read);
    }

    public function test_the_newest_messages_of_several_inboxes_read_only_what_they_need(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->newActor();
        $reader = $this->actor();
        $first = $this->inboxWith($writer, $reader);
        $second = $this->inboxWith($writer, $reader);
        $this->fillInboxReadBy($first->id, $writer, $reader, 1000, 0);
        $this->fillInboxReadBy($second->id, $writer, $reader, 1000, 0);
        $filters = MessageFilters::inInbox([$first->id, $second->id])->last(50);

        $read = $this->recordsReadFrom('messages', function () use ($inboxes, $filters): void {
            $this->assertCount(50, $inboxes->findMessages($filters, new MessageHeaders()));
        });

        $this->assertLessThanOrEqual(150, $read);
    }

    public function test_a_read_without_a_bound_and_a_limit_below_one_are_refused(): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertThrows(
            fn () => $inboxes->findMessages(MessageFilters::all()->unreadBy($this->newActor())),
            InvalidSelection::class,
        );

        $this->assertThrows(
            fn () => $inboxes->findMessages(MessageFilters::all()->unreadBy($this->newActor()), new MessageHeaders()),
            InvalidSelection::class,
        );

        $this->assertThrows(
            fn () => $inboxes->findMessages(MessageFilters::all()),
            InvalidArgumentException::class,
        );

        $this->assertThrows(
            fn () => $inboxes->findMessages(MessageFilters::inInbox('one')->last(-1)),
            InvalidArgumentException::class,
        );

        $this->assertCount(0, $inboxes->findMessages(MessageFilters::all()->only([])));
    }

    public function test_the_messages_of_several_inboxes_come_by_time_in_one_query(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->actor();
        $first = $this->inboxWith($writer);
        $second = $this->inboxWith($writer);
        $sent = [];

        foreach ([$first, $second, $first, $second, $first] as $number => $inbox) {
            $this->travel(1)->seconds();

            $sent[] = $inboxes->send($inbox->id, "Message {$number}")->id;
        }

        $filters = MessageFilters::inInbox([$first->id, $second->id]);

        $queries = $this->queriesOn('messages', function () use ($inboxes, $filters, $sent): void {
            $this->assertSame(array_slice($sent, 2), $inboxes->findMessages($filters->last(3))->keys()->all());
        });

        $this->assertCount(1, $queries);
        $this->assertSame($sent, $inboxes->findMessages($filters)->keys()->all());
    }

    public function test_a_message_of_another_inbox_is_not_given_and_stays_unread(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $asker = $this->actor();
        $reader = $this->newActor();
        $inbox = $this->inboxWith($asker, $reader);
        $secondInbox = $this->inboxWith($asker, $reader);
        $message = $inboxes->send($inbox->id, 'Hello');

        $found = $this->asActor(
            $reader,
            fn () => Option::fromValue(
                $inboxes->findMessages(MessageFilters::inInbox($secondInbox->id)->only($message->id))->first(),
            ),
        );

        $this->assertTrue($found->isEmpty());
        $this->assertDatabaseCount('message_receipts', 0);
    }

    public function test_messages_come_once_in_the_order_of_their_ids_and_one_that_is_gone_is_left_out(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $first = $inboxes->send($inbox->id, 'A');
        $second = $inboxes->send($inbox->id, 'B');

        $found = $inboxes->findMessages(
            MessageFilters::all()->only($second->id, 'gone', $first->id, $second->id),
        );

        $this->assertSame([$second->id, $first->id], $found->keys()->all());
    }

    public function test_looking_up_messages_leaves_them_unread_until_the_reader_marks_them(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $reader);
        $otherInbox = $this->inboxWith($this->actor(), $reader);
        $message = $inboxes->send($inbox->id, 'Hello');
        $other = $inboxes->send($otherInbox->id, 'Elsewhere');
        $filters = MessageFilters::all()->only([$message->id, $other->id]);

        $this->recordEvents();

        $inboxes = $this->domain(InboxesApi::class);
        $headers = $this->asActor($reader, fn () => $inboxes->findMessages($filters, new MessageHeaders()));
        $messages = $this->asActor($reader, fn () => $inboxes->findMessages($filters));
        $byId = $this->asActor($reader, fn () => $inboxes->findMessageById($message->id))->get();
        $versions = $headers->pluck('version', 'id')->all();
        $inboxIds = [$inbox->id, $otherInbox->id];

        $this->assertCount(2, $messages);
        $this->assertSame($message->id, $byId->id);
        $this->assertNotRaised(MessageRead::class);
        $this->assertDatabaseCount('message_receipts', 0);

        $this->asActor($reader, fn () => $inboxes->read($inboxIds, $versions));
        $this->asActor($reader, fn () => $inboxes->read($inboxIds, $versions));

        $this->assertRaisedTimes(MessageRead::class, 2);
        $this->assertDatabaseCount('message_receipts', 2);
        $this->assertCount(0, $inboxes->findMessages($filters->unreadBy($reader), new MessageHeaders()));
    }

    public function test_a_fact_that_was_not_selected_is_refused_and_a_selected_one_that_is_none_is_none(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $inbox = $this->inboxWith($viewer);
        $message = $inboxes->send($inbox->id, 'Hello');

        $selected = Option::fromValue(
            $inboxes->findMessages(MessageFilters::all()->withQuoteAndFiles()->only($message->id))->first(),
        )->get();

        $filters = InboxFilters::all()->withMembers();
        $strangerId = $this->newActor()->actorId();

        $this->assertTrue($selected->quotedMessage()->isEmpty());

        $selected->attachedUploads()->push('changed by one caller');

        $this->assertCount(0, $selected->attachedUploads());
        $this->assertTrue($inboxes->findMany($filters->only($inbox->id))->sole()->joinedAtOf($strangerId)->isEmpty());

        $this->assertThrows(
            fn () => $inboxes->findMessageById($message->id)->get()->quotedMessage(),
            RelationNotSelected::class,
        );

        $this->assertThrows(
            fn () => $inboxes->findOrFailById($inbox->id)->joinedAtOf($strangerId),
            RelationNotSelected::class,
        );
    }

    public function test_headers_are_read_without_the_text_of_the_messages(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $message = $inboxes->send($inbox->id, 'Hello');
        $filters = MessageFilters::inInbox($inbox->id)->last(20);

        DB::enableQueryLog();

        $headers = $inboxes->findMessages($filters, new MessageHeaders());
        $queries = implode(' ', array_column(DB::getQueryLog(), 'query'));

        $this->assertSame([$message->id], $headers->keys()->all());
        $this->assertStringNotContainsString('body', $queries);
        $this->assertStringNotContainsString('*', $queries);

        $heavyFilters = $filters->withQuoteAndFiles();

        $this->assertThrows(static fn () => $inboxes->findMessages($heavyFilters, new MessageHeaders()), InvalidSelection::class);
    }

    public function test_the_writer_does_not_get_a_receipt_for_their_own_message(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor(), $this->newActor());
        $message = $inboxes->send($inbox->id, 'Hello');

        $inboxes->read([$inbox->id], [$message->id => $message->version]);

        $this->assertDatabaseCount('message_readers', 0);
    }

    public function test_a_message_marked_unread_is_read_again_and_keeps_its_first_receipt(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $reader);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->asActor($reader, fn () => $inboxes->read([$inbox->id], [$message->id => $message->version]));
        $this->asActor($reader, fn () => $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $message->id)));
        $this->asActor($reader, fn () => $inboxes->read([$inbox->id], [$message->id => $message->version]));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertDatabaseCount('message_receipts', 1);
    }

    public function test_a_quoted_message_comes_with_the_reply_and_stays_unread(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $reader);
        $question = $inboxes->send($inbox->id, 'Why?');
        $reply = $inboxes->send($inbox->id, 'So', new Some($question->id));
        $filters = MessageFilters::inInbox($inbox->id)->withQuoteAndFiles();

        $found = $this->asActor(
            $reader,
            fn () => Option::fromValue($inboxes->findMessages($filters->only($reply->id))->first()),
        )->get();

        $this->assertSame('Why?', $found->quotedMessage()->get()->body);

        $this->asActor($reader, fn () => $inboxes->read([$inbox->id], [$found->id => $found->version]));

        $this->assertDatabaseMissing('message_readers', ['message_id' => $question->id]);

        $this->assertDatabaseHas('message_readers', [
            'message_id' => $reply->id,
            'actor_id' => $reader->actorId(),
        ]);
    }

    public function test_what_was_not_selected_fails_when_it_is_read(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $inbox = $this->inboxWith($viewer, $this->newActor());
        $message = $inboxes->send($inbox->id, 'Hello');
        $plain = $inboxes->findMessageById($message->id)->get();

        $this->assertThrows(fn () => $plain->awaitsOthers(), RelationNotSelected::class);
        $this->assertThrows(fn () => $plain->attachedUploads(), RelationNotSelected::class);

        $filters = MessageFilters::inInbox($inbox->id);

        $condition = Option::fromValue(
            $inboxes->findMessages($filters->withDelivery($viewer)->only($message->id))->first(),
        )
            ->get()
            ->awaitsOthers();

        $this->assertTrue(
            $condition,
        );
    }

    public function test_a_new_member_makes_no_message_that_was_read_wait_again(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $reader = $this->newActor();
        $inbox = $this->inboxWith($viewer, $reader);
        $message = $inboxes->send($inbox->id, 'Hello');

        $filters = MessageFilters::inInbox($inbox->id)->withDelivery($viewer)->only($message->id);
        $isAwaited = static fn (): bool => $inboxes->findMessages($filters)->sole()->awaitsOthers();

        $this->assertTrue($isAwaited());

        $this->asActor($reader, static fn () => $inboxes->read($inbox->id, [$message->id => $message->version]));
        $this->assertFalse($isAwaited());

        $this->travel(1)->minutes();
        $this->dispatch(new AddInboxMemberCommand($inbox->id, $this->newActor()->actorId()));

        $this->assertFalse($isAwaited());
    }

    public function test_a_message_waits_for_a_member_from_when_it_joined_until_it_read_it(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $this->inboxWith($this->actor());

        $inboxes->send($inbox->id, 'Before it came');

        $this->travel(1)->minutes();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $agent->actorId()));

        $first = $inboxes->send($inbox->id, 'First');
        $second = $inboxes->send($inbox->id, 'Second');
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agent);

        $foundIds = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame([$first->id, $second->id], $foundIds);

        $this->asActor($agent, fn () => $inboxes->read([$inbox->id], [$first->id => $first->version]));

        $this->assertSame([$second->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_a_message_waits_again_once_it_is_changed_or_made_unread_and_no_more_for_one_who_left(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $agent);
        $message = $inboxes->send($inbox->id, 'First');
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agent);

        $read = fn (int $version) => $this->asActor(
            $agent,
            static fn () => $inboxes->read($inbox->id, [$message->id => $version]),
        );

        $read($message->version);

        $this->assertFalse($inboxes->messageExists($filters));

        $this->asActor($agent, fn () => $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $message->id)));

        $this->assertTrue($inboxes->messageExists($filters));

        $read($message->version);

        $this->dispatch(new UpdateMessageCommand($inbox->id, $message->id, UpdateMessageData::new('Second')));

        $this->assertTrue($inboxes->messageExists($filters));

        $inboxes->removeMember($inbox->id, $agent->actorId());

        $this->assertFalse($inboxes->messageExists($filters));
        $this->assertDatabaseCount('awaited_readers', 0);
    }

    public function test_the_unread_question_of_a_chat_of_many_messages_reads_only_the_unread_ones(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $writer = $this->newActor();
        $reader = $this->actor();
        $inbox = $this->inboxWith($writer, $reader);
        $unread = $this->fillInboxReadBy($inbox->id, $writer, $reader, 2000, 2);
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($reader);
        $found = null;

        $read = $this->recordsReadFrom('messages', static function () use ($inboxes, $filters, &$found): void {
            $found = $inboxes->findMessages($filters, new MessageHeaders());
        });

        $this->assertEqualsCanonicalizing($unread, $found->keys()->all());
        $this->assertLessThanOrEqual(2, $read);
    }

    public function test_the_newest_message_an_actor_has_seen_comes_once_for_each_inbox_it_is_in(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $first = $this->inboxWith($this->actor(), $reader);
        $second = $this->inboxWith($this->actor(), $reader);
        $foreign = $this->inboxWith($this->actor());
        $unopened = $this->inboxWith($this->actor(), $reader);

        $older = $inboxes->send($first->id, 'Older');
        $newest = $inboxes->send($first->id, 'Newest');

        $inboxes->send($first->id, 'Unread');

        $written = $this->asActor($reader, fn () => $inboxes->send($second->id, 'Own'));

        $inboxes->send($foreign->id, 'Elsewhere');
        $inboxes->send($unopened->id, 'Unopened');

        $versions = [
            $older->id => $older->version,
            $newest->id => $newest->version,
        ];

        $this->asActor($reader, fn () => $inboxes->read([$first->id], $versions));

        $filters = MessageFilters::all()->newestSeenPerInboxOf($reader)->last(10);
        $found = $inboxes->findMessages($filters)->keys()->all();

        $this->assertEqualsCanonicalizing([$newest->id, $written->id], $found);
    }

    public function test_a_message_from_before_an_actor_joined_is_not_seen(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $message = $inboxes->send($inbox->id, 'Before joining');
        $reader = $this->newActor();

        $this->travel(1)->seconds();

        $inboxes->addMember($inbox->id, $reader->actorId());

        $filters = MessageFilters::inInbox($inbox->id)->newestSeenPerInboxOf($reader)->last(1);

        $this->assertFalse($inboxes->messageExists($filters->only($message->id)));
        $this->assertCount(0, $inboxes->findMessages($filters));
    }

    public function test_a_reply_to_a_message_of_another_inbox_is_refused_and_null_starts_a_new_thread(): void
    {
        Storage::fake('uploads');

        $inboxes = $this->domain(InboxesApi::class);
        $actor = $this->actor();
        $inbox = $this->inboxWith($actor);
        $foreignMessage = $inboxes->send($this->inboxWith($actor)->id, 'Elsewhere');
        $file = UploadedFile::fake()->create('plan.txt', 1);

        $this->assertThrows(
            fn () => $inboxes->send($inbox->id, 'So', new Some($foreignMessage->id), files: $file),
            ModelNotFoundException::class,
        );

        $this->assertThrows(
            fn () => $inboxes->send($inbox->id, 'So', new Some($foreignMessage->id)),
            ModelNotFoundException::class,
        );

        $this->assertDatabaseCount('uploads', 0);

        $this->assertSame(1, $inboxes->send($inbox->id, 'New', new None())->number);
    }

    public function test_two_files_sent_together_come_in_their_order_and_belong_to_the_inbox_alone(): void
    {
        Storage::fake('uploads');

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $files = [UploadedFile::fake()->create('one.txt', 1), UploadedFile::fake()->create('two.txt', 1)];
        $message = $inboxes->send($inbox->id, 'Both', files: $files);
        $filters = MessageFilters::inInbox($inbox->id)->withQuoteAndFiles();

        $uploads = Option::fromValue($inboxes->findMessages($filters->only($message->id))->first())
            ->get()
            ->attachedUploads();

        $actual = $uploads->map(static fn ($upload): string => $upload->name)->values()->all();

        $this->assertSame(
            ['one.txt', 'two.txt'],
            $actual,
        );

        $this->assertFalse($uploads->contains(static fn ($upload): bool => $upload->isShared()));
    }

    public function test_words_past_the_limit_are_refused_and_shorter_ones_are_sent(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());

        $this->assertThrows(fn () => $inboxes->send($inbox->id, str_repeat('a', 20001)), ValidationException::class);
        $this->assertSame(1, $inboxes->send($inbox->id, str_repeat('a', 20000))->number);
    }

    public function test_a_reaction_given_and_taken_back_answers_with_the_same_message(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $message = $inboxes->send($inbox->id, 'Hello');

        $added = $inboxes->addReaction($inbox->id, $message->id, Reaction::cases()[0]);
        $removed = $inboxes->removeReaction($inbox->id, $message->id, Reaction::cases()[0]);

        $this->assertSame([$message->id, $message->id], [$added->id, $removed->id]);
        $this->assertTrue($added->createdAt->equalTo($removed->createdAt));
    }

    public function test_a_message_changes_when_it_is_edited_read_reacted_to_answered_or_has_one_taken_away(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $reader);
        $edited = $inboxes->send($inbox->id, 'Edited');
        $read = $inboxes->send($inbox->id, 'Read');
        $reacted = $inboxes->send($inbox->id, 'Reacted');
        $answered = $inboxes->send($inbox->id, 'Answered');
        $unread = $inboxes->send($inbox->id, 'Unread');
        $unreacted = $inboxes->send($inbox->id, 'Unreacted');
        $untouched = $inboxes->send($inbox->id, 'Untouched');

        $this->asActor($reader, fn () => $inboxes->read([$inbox->id], [$unread->id => $unread->version]));

        $inboxes->addReaction($inbox->id, $unreacted->id, Reaction::cases()[0]);

        $this->travel(1)->minutes();

        $since = now();

        $this->dispatch(new UpdateMessageCommand($inbox->id, $edited->id, UpdateMessageData::new('Edited again')));

        $this->asActor($reader, fn () => $inboxes->read([$inbox->id], [$read->id => $read->version]));

        $inboxes->addReaction($inbox->id, $reacted->id, Reaction::cases()[0]);

        $answer = $inboxes->send($inbox->id, 'Answer', new Some($answered->id));

        $this->asActor($reader, fn () => $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $unread->id)));

        $inboxes->removeReaction($inbox->id, $unreacted->id, Reaction::cases()[0]);

        $filters = MessageFilters::inInbox($inbox->id)->changedSince($since);
        $changed = $inboxes->findMessages($filters, new MessageHeaders())->pluck('id')->all();

        $expected = [$edited->id, $read->id, $reacted->id, $answered->id, $answer->id, $unread->id, $unreacted->id];

        $this->assertNotContains($untouched->id, $changed);
        $this->assertEqualsCanonicalizing($expected, $changed);
    }

    public function test_a_message_whose_answer_is_deleted_counts_as_changed(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($this->actor());
        $answered = $inboxes->send($inbox->id, 'Answered');
        $answer = $inboxes->send($inbox->id, 'Answer', new Some($answered->id));

        $this->travel(1)->minutes();

        $since = now();

        $this->dispatch(new DeleteMessageCommand($inbox->id, $answer->id));

        $filters = MessageFilters::inInbox($inbox->id)->changedSince($since);
        $changed = $inboxes->findMessages($filters, new MessageHeaders());

        $this->assertSame([$answered->id], $changed->pluck('id')->all());
    }
}
