<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Migrations;

use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Tests\Support\SeedsAskedMessages;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Tasks/database/migrations/2027_03_30_110100_fill_in_the_chat_of_the_messages_tasks_wait_for.php')]
final class FillInTheChatOfTheMessagesTasksWaitForTest extends EngineTestCase
{
    use SeedsAskedMessages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedChat();
    }

    #[WritesRecords('a wait kept by a version that did not keep the chat')]
    public function test_a_wait_that_is_there_already_gets_the_chat_of_its_message(): void
    {
        $this->blockOn($this->messageOf($this->writer));

        DB::table('task_waits')->update(['inbox_id' => null]);

        $file = 'domain/Tasks/database/migrations/2027_03_30_110100_fill_in_the_chat_of_the_messages_tasks_wait_for.php';
        (require base_path($file))->up();

        $this->assertSame($this->inboxId, TaskWait::queryUnder($this->blockedTask()::query())->sole()->inbox_id->get());
    }
}
