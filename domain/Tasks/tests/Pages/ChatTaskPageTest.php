<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatTaskPage::class)]
final class ChatTaskPageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_docked_task_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('panel.openKey', ChildScreen::of(ChatTaskPage::class)->key)
                ->where('panel.backHref', route('chats.tasks', ['inbox' => $chatId]))
                ->where('panel.recordHref', $uri)
                ->has('record.title')
                ->has('record.state')
                ->has('record.menu.groups.0.items')
                ->has('timeline.entries', 0));
    }

    public function test_the_list_of_tasks_has_no_way_back(): void
    {
        [$chatId] = $this->dockedChat();

        $this->get(route('chats.tasks', ['inbox' => $chatId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('panel.backHref')
                ->missing('panel.recordHref'));
    }

    public function test_a_task_that_does_not_exist_opens_the_chat_alone(): void
    {
        [$chatId] = $this->dockedChat();

        $this->withExceptionHandling()
            ->get(route('chats.tasks.show', [
                'inbox' => $chatId,
                'record' => $chatId,
            ]))
            ->assertRedirect(route('chats.show', $chatId));
    }

    /**
     * A chat of the signed-in user with a task docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Task::class, $task->id));

        return [$chatId, $task->id];
    }
}
