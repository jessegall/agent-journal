<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Docking\DockableTask;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\TasksApi;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatTaskPage::class)]
final class ChatTaskPageTest extends EngineTestCase
{
    public function test_the_docked_task_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $dockItemId] = $this->dockedChat();

        $this->get(route('chats.tasks.show', ['inbox' => $chatId, 'dock' => $dockItemId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.panel.openKey', ChatTaskPage::key())
                ->has('record.title'));
    }

    public function test_a_card_of_another_chat_is_not_found(): void
    {
        [, $dockItemId] = $this->dockedChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Else']), [$this->actor()])->id;

        $this->withExceptionHandling()
            ->get(route('chats.tasks.show', ['inbox' => $secondChatId, 'dock' => $dockItemId]))
            ->assertNotFound();
    }

    /**
     * A chat of the signed-in user with a task docked in it; gives the chat's id and the docked card's id.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$user])->id;

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Socket',
            'brief' => 'It drops.',
        ]));

        $this->domain(ChatApi::class)->dock($chatId, new DockableTask($task->id));

        $dockItemId = $this->get(route('chats.show', ['inbox' => $chatId]))->inertiaProps('dock.items.0.key');

        return [
            $chatId,
            $dockItemId,
        ];
    }
}
