<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Options\Some;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Listeners\OpenTasksWaitingForMessage;
use Domain\Tasks\Tests\Support\SeedsAskedMessages;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenTasksWaitingForMessage::class)]
final class OpenTasksWaitingForMessageTest extends EngineTestCase
{
    use SeedsAskedMessages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $this->seedChat();
    }

    public function test_the_answer_of_another_opens_the_task(): void
    {
        $asked = $this->messageOf($this->writer);

        $this->blockOn($asked);

        $this->messageOf($this->other, repliesTo: new Some($asked));

        $this->assertSame(TaskStatus::Open, $this->blockedTask()->status);
        $this->assertCount(0, $this->blockedTask()->waits);
    }

    public function test_another_message_and_an_own_reply_leave_the_task_blocked(): void
    {
        $asked = $this->messageOf($this->writer);
        $another = $this->messageOf($this->writer);

        $this->blockOn($asked);

        $this->messageOf($this->other);
        $this->messageOf($this->other, repliesTo: new Some($another));
        $this->messageOf($this->writer, repliesTo: new Some($asked));

        $this->domain(InboxesApi::class)->deleteMessage($this->inboxId, $another);

        $this->assertSame(TaskStatus::Blocked, $this->blockedTask()->status);
    }

    public function test_taking_the_message_back_opens_the_task(): void
    {
        $asked = $this->messageOf($this->writer);

        $this->blockOn($asked);

        $this->domain(InboxesApi::class)->deleteMessage($this->inboxId, $asked);

        $this->assertSame(TaskStatus::Open, $this->blockedTask()->status);
    }

    public function test_putting_the_chat_in_the_archive_opens_the_task(): void
    {
        $asked = $this->messageOf($this->writer);

        $this->blockOn($asked);

        $this->dispatch(new ArchiveInboxCommand($this->inboxId));

        $this->assertSame(TaskStatus::Open, $this->blockedTask()->status);
    }

    public function test_deleting_the_chat_opens_the_task(): void
    {
        $asked = $this->messageOf($this->writer);

        $this->blockOn($asked);

        $this->dispatch(new DeleteInboxCommand($this->inboxId));

        $this->assertSame(TaskStatus::Open, $this->blockedTask()->status);
    }
}
