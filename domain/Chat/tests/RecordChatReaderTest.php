<?php

declare(strict_types=1);

namespace Domain\Chat\Tests;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Support\RecordChatReader;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;

#[Tests(RecordChatReader::class)]
final class RecordChatReaderTest extends EngineTestCase
{
    public function test_only_a_link_to_a_chat_makes_a_chat_of_the_record(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()]);

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));

        $record = RecordReference::to(Task::class, $task->id);
        $reader = $this->app->make(RecordChatReader::class);

        $this->dispatch(new CreateLinkCommand($record->toText(), "switched-off:{$inbox->id}"));

        $isChatBeforeLink = $reader->isChatOf($record, $inbox->id);

        $this->dispatch(new CreateLinkCommand($record->toText(), RecordReference::to(Inbox::class, $inbox->id)->toText()));

        $this->assertFalse($isChatBeforeLink);
        $this->assertTrue($reader->isChatOf($record, $inbox->id));
        $this->assertSame([$inbox->id], $reader->chatIdsOf($record));
    }
}
