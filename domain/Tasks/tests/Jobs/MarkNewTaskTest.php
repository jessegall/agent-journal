<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\MarkNewTask;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkNewTask::class)]
final class MarkNewTaskTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();
        $this->agent = $this->newActor();

        $this->chatId = $this->openInbox('Talk', [$user, $this->agent])->id;
    }

    public function test_a_task_created_in_a_chat_shows_in_the_chat_itself_with_its_title_and_opens_the_task(): void
    {
        $taskId = $this->createTaskInChat();

        $address = route('chats.tasks.show', [$this->chatId, $taskId], absolute: false);

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.text', __('tasks.mark.created'))
            ->where('entries.items.0.details.0.value', 'Fix the socket')
            ->where('entries.items.0.isInline', true)
            ->where('entries.items.0.href', $address)
            ->where('entries.items.0.panelHref', $address));
    }

    public function test_a_new_task_is_not_docked(): void
    {
        $this->createTaskInChat();

        $this->assertSame(0, DockItem::query()->openIn($this->chatId)->count());
    }

    public function test_the_line_of_a_deleted_task_stays_and_opens_no_task(): void
    {
        $this->dispatch(new DeleteTaskCommand($this->createTaskInChat()));

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', __('tasks.mark.created'))
            ->where('entries.items.0.href', null));
    }

    public function test_a_task_created_outside_a_run_leaves_no_line(): void
    {
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * Creates a task as the agent in a run of the chat, and gives its id.
     */
    private function createTaskInChat(): string
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));

        return $this->asActor($this->agent, fn () => $this->dispatch($command))->id;
    }
}
