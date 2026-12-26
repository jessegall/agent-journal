<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Live\LiveGroup;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadMessageCommand::class)]
final class ReadMessageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_opening_a_message_records_its_reader_once(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $inbox = $this->inboxWith($writer, $reader);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Hello');

        $this->recordEvents();

        $this->asActor($reader, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));
        $this->asActor($reader, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertRaised(MessageRead::class, fn (MessageRead $event) => $event->readerId === $reader->actorId());
    }

    public function test_someone_outside_the_inbox_reads_it_too(): void
    {
        $writer = $this->actor();
        $stranger = $this->newActor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Open');

        $this->recordEvents();

        $this->asActor($stranger, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertRaised(MessageRead::class, fn (MessageRead $event) => $event->readerId === $stranger->actorId());
    }

    public function test_a_message_of_another_inbox_is_not_found(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $different = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($different->id, 'Elsewhere');

        $this->assertThrows(
            fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)),
            ModelNotFoundException::class,
        );
    }

    public function test_a_user_who_reads_a_line_of_an_agent_changes_only_the_number_of_unread_messages(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertGroupsOfReading(['MessageCountEvent'], $user, $agent);
    }

    public function test_an_agent_who_reads_the_message_of_a_user_changes_the_chat(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertGroupsOfReading(['MessageEvent'], $agent, $user);
    }

    public function test_a_user_who_reads_a_reply_changes_both(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertGroupsOfReading(['MessageCountEvent', 'MessageEvent'], $user, $agent, isReply: true);
    }

    /**
     * Asserts which groups of events a new message of the writer joins as the reader opens it.
     *
     * @param  list<string>  $groups
     * @param  Actor  $reader
     * @param  Actor  $writer
     * @param  bool  $isReply  whether the message replies to one of the reader
     */
    private function assertGroupsOfReading(array $groups, Actor $reader, Actor $writer, bool $isReply = false): void
    {
        $inbox = $this->inboxWith($reader, $writer);
        $question = $this->asActor($reader, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Did it pass?'));
        $replied = Option::when($isReply, static fn (): string => $question->id);

        $message = $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'It did.', $replied),
        );

        $this->recordEvents();

        $this->asActor($reader, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));

        $this->assertRaised(MessageRead::class, function (MessageRead $event) use ($groups): bool {
            $this->assertEqualsCanonicalizing($groups, LiveGroup::namesOf($event));

            return true;
        });
    }
}
