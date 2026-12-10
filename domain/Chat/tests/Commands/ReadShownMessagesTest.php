<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Http\Enums\PageData;
use App\Messages\Models\MessageReadEntry;
use Domain\Chat\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Chat\Events\ChatUnreadChanged;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * The viewer reads the messages a page showed it in one action: each shown message gets one read of the viewer, a
 * message shown twice too, and a message not shown stays unread.
 */
#[TestsCommand(ReadShownMessagesCommand::class)]
final class ReadShownMessagesTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages', 'message_reads', 'message_handlings'];

    public function test_each_shown_message_is_read_once_and_the_rest_stay_unread(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $first = $this->journal->postMessage('Planner', $inbox, 'Which port?');
        $second = $this->journal->postMessage('Planner', $inbox, 'Which host?');
        $unshown = $this->journal->postMessage('Planner', $inbox, 'Which user?');

        $this->journal->actAs('Owner')->run(new ReadShownMessagesCommand($inbox->id, [$first->id, $second->id, $first->id]));

        $this->assertSame(2, MessageReadEntry::query()->whereIn('message_id', [$first->id, $second->id])->count());
        $this->assertSame(0, MessageReadEntry::query()->where('message_id', $unshown->id)->count());
    }

    public function test_reading_changes_the_unread_count_of_that_chat_alone(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $message = $this->journal->postMessage('Planner', $inbox, 'Which port?');
        Event::fake([ChatUnreadChanged::class]);

        $this->journal->actAs('Owner')->run(new ReadShownMessagesCommand($inbox->id, [$message->id]));

        Event::assertDispatched(
            ChatUnreadChanged::class,
            fn (ChatUnreadChanged $changed) => $changed->eventName() === PageData::ChatUnread->eventNameFor($inbox->id),
        );
    }
}
