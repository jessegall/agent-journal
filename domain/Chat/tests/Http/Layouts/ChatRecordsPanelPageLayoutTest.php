<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http\Layouts;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[Tests(ChatRecordsPanelPageLayout::class)]
final class ChatRecordsPanelPageLayoutTest extends EngineTestCase
{
    use SwitchesPages;

    #[TestWith(['chats.documents', 'chats.tasks'])]
    #[TestWith(['chats.tasks', 'chats.documents'])]
    #[TestWith(['chats.documents.show', 'chats.tasks.show'])]
    public function test_a_tab_opened_from_another_one_brings_its_own_and_keeps_the_conversation(
        string $from,
        string $to,
    ): void {
        $this->freezeSecond();

        [$chatId, $documentId, $taskId] = $this->chatWithADocumentAndATask();

        $addresses = [
            'chats.documents' => "/chats/{$chatId}/documents",
            'chats.tasks' => "/chats/{$chatId}/tasks",
            'chats.documents.show' => "/chats/{$chatId}/documents/{$documentId}",
            'chats.tasks.show' => "/chats/{$chatId}/tasks/{$taskId}",
        ];

        $kept = $this->assertSameFrom(
            $this->openWhole($addresses[$from]),
            $this->openWhole($addresses[$to]),
            $addresses[$to],
        );

        $this->assertContains('entries', $kept);
    }

    /**
     * A chat of the signed-in user with a document and a task docked in it; gives the ids of the three.
     *
     * @return array{string, string, string}
     */
    private function chatWithADocumentAndATask(): array
    {
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;

        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Text.')),
        );

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Look', brief: 'Look at it.')));
        $chats = $this->domain(ChatApi::class);

        $chats->dock($chatId, RecordReference::to(Document::class, $document->id));
        $chats->dock($chatId, RecordReference::to(Task::class, $task->id));

        return [$chatId, $document->id, $task->id];
    }
}
