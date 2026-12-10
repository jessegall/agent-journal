<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Events\MessageRead;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Models\MessageHandling;
use App\Messages\Models\MessageReadEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A member reads a message of an inbox it is attached to and the read is kept; a message of an inbox it is not
 * attached to, or has left, is refused and nothing is kept. Each reader's first read raises MessageRead once, and a
 * reread only moves its last read time.
 */
#[TestsCommand(ReadMessageCommand::class)]
final class ReadMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages', 'message_reads', 'message_handlings'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Reviewer')->agent('Stranger')->sharedInbox('Owner', 'Planner');
    }

    public function test_a_member_reads_the_message_and_the_read_is_kept(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Start the build.');

        $shown = $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id))->get();

        $this->assertSame($message->id, $shown->id);
        $entry = MessageReadEntry::query()->sole();
        $this->assertSame(
            [$message->id, $this->journal->agentCalled('Planner')->id],
            [$entry->message_id, $entry->reader_id],
        );
    }

    public function test_a_message_of_an_inbox_the_reader_is_not_in_is_refused(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Start the build.');

        $this->assertThrows(
            fn () => $this->journal->actAs('Stranger')->run(new ReadMessageCommand($message->inbox_id, $message->id)),
            InboxUnavailable::class,
        );
        $this->assertSame(0, MessageReadEntry::query()->count());
    }

    public function test_two_members_each_get_their_receipt_and_one_fact(): void
    {
        $members = array_map($this->journal->actorCalled(...), ['Owner', 'Planner', 'Reviewer']);
        $inbox = Inbox::query()->findOrFail($this->journal->run(new OpenInboxCommand($members, 'Team'))->get()->id);
        $message = $this->journal->postMessage('Owner', $inbox, 'Start the build.');
        Event::fake([MessageRead::class]);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));
        $this->journal->actAs('Reviewer')->run(new ReadMessageCommand($message->inbox_id, $message->id));

        Event::assertDispatchedTimes(MessageRead::class, 2);
        $this->assertEqualsCanonicalizing(
            [$this->journal->agentCalled('Planner')->id, $this->journal->agentCalled('Reviewer')->id],
            MessageReadEntry::query()->pluck('reader_id')->all(),
        );
    }

    public function test_a_reread_keeps_the_first_fact_unique_and_moves_the_last_read_time(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Start the build.');
        Event::fake([MessageRead::class]);

        $this->journal->useServerClockAt(CarbonImmutable::parse('2026-11-28 12:00:00'));
        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));
        $first = MessageReadEntry::query()->sole();
        $this->journal->moveServerClockTo(CarbonImmutable::parse('2026-11-28 12:05:00'));
        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));

        Event::assertDispatchedTimes(MessageRead::class, 1);
        $again = MessageReadEntry::query()->sole();
        $this->assertTrue($again->read_at->equalTo($first->read_at));
        $this->assertTrue($again->last_read_at->greaterThan($first->last_read_at));
    }

    public function test_a_member_who_left_is_refused(): void
    {
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $message = $this->journal->postMessage('Owner', $chat, 'Start the build.');
        $this->journal->run(new RemoveInboxMembersCommand($chat->id, [$this->journal->actorCalled('Planner')]));

        $this->assertThrows(
            fn () => $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id)),
            InboxUnavailable::class,
        );
        $this->assertSame(0, MessageReadEntry::query()->count());
    }

    public function test_a_user_reads_and_no_work_starts(): void
    {
        $message = $this->journal->postMessage('Planner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Look.');

        $this->journal->actAs('Owner')->run(new ReadMessageCommand($message->inbox_id, $message->id));

        $this->assertSame(0, MessageHandling::query()->count());
    }

    public function test_a_replying_agent_joins_and_its_grant_is_delivered_once(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Build it.');

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));
        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));

        $grant = MessageHandling::query()->sole();
        $this->assertNotNull($grant->delivered_at);
    }
}
