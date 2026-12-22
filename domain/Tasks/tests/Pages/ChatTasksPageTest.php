<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Records\RecordReference;
use App\Http\Live\LiveGroup;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[PageTest(ChatTasksPage::class)]
final class ChatTasksPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsToolCalls;

    public function test_the_tab_lists_the_docked_tasks_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(ChatTasksPage::class)->key)
            ->has('items', 1)
            ->where('items.0.href', $panelAddress)
            ->where('items.0.settings', [])
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_a_row_shows_the_priority_only_when_it_is_high_or_critical(): void
    {
        [$chatId] = $this->dockedChat();
        $data = CreateTaskData::new(title: 'Outage', brief: 'Down.', priority: TaskPriority::Critical->value);
        $critical = $this->dispatch(new CreateTaskCommand($data));

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Task::class, $critical->id));

        $items = collect($this->get(route('chats.tasks', ['inbox' => $chatId]))->inertiaProps('items'))->keyBy('label');

        $this->assertSame(['priority'], array_column($items['Outage']['settings'], 'mark'));
        $this->assertSame([], $items['Socket']['settings']);
    }

    public function test_the_started_task_the_agent_last_wrote_on_stands_above_the_list(): void
    {
        $user = $this->actor();
        $host = $this->host();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $host])->id;

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask', null));

        $written = $this->startedTaskOf($host, 'Written on');

        $this->travel(5)->minutes();
        $this->startedTaskOf($host, 'Started later');

        $this->travel(5)->minutes();

        $this->asActor($host, fn (): mixed => $this->dispatch(
            new CreateTaskLogCommand($written, CreateTaskLogData::new(text: 'Half way')),
        ));

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask.key', $written)
            ->missing('currentTask.logText')
            ->has('currentTask.startedAt')
            ->where('currentTask.href', route('chats.tasks.show', ['inbox' => $chatId, 'record' => $written]))
            ->has('currentTask.others', 0));
    }

    #[TimeLimit(seconds: 5, reason: 'Replays native subagent hooks to start a subagent in the chat.')]
    public function test_the_task_of_a_working_subagent_stands_above_the_list_while_the_agent_has_none(): void
    {
        $user = $this->actor();
        $host = $this->host();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $host])->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');

        $child = Agent::query()->inSubject(InboxSubject::of($chatId))->newestNumberFirst()->firstOrFail()->asResource();
        $task = $this->startedTaskOf($child, 'Done by the subagent');

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask.key', $task)
            ->where('currentTask.agentName', $child->name));
    }

    public function test_the_tab_and_its_record_are_read_again_when_a_task_changes(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $list = $this->get(route('chats.tasks', ['inbox' => $chatId]))->viewData('page');

        $uri = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $record = $this->get($uri)->viewData('page');

        $listListeners = json_encode($list['liveProps']['items'], JSON_THROW_ON_ERROR);
        $recordListeners = json_encode($record['liveProps']['record'], JSON_THROW_ON_ERROR);
        $taskEvents = LiveGroup::nameOf(TaskEvent::class);

        $this->assertStringContainsString($taskEvents, $listListeners);
        $this->assertStringContainsString($taskEvents, $recordListeners);
    }

    public function test_the_tab_lists_the_tasks_made_or_named_in_the_chat_also_without_a_card(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Elsewhere')));

        $named = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Named')));

        $this->domain(InboxesApi::class)->send($chatId, "Look at task {$named->number}.");

        $this->workInRun($user, $chatId);

        $made = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Made')));

        $this->domain(ChatApi::class)->undock(RecordReference::to(Task::class, $made->id));

        $items = $this->get(route('chats.tasks', ['inbox' => $chatId]))->inertiaProps('items');

        $this->assertEqualsCanonicalizing([$named->id, $made->id], array_column($items, 'key'));
    }

    public function test_the_tasks_stand_in_the_groups_of_their_status_with_the_ended_ones_folded(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $this->workInRun($user, $chatId);

        $this->taskWith(TaskStatus::Cancelled);
        $this->taskWith(TaskStatus::Open);
        $this->taskWith(TaskStatus::Blocked);
        $this->taskWith(TaskStatus::Completed);
        $this->taskWith(TaskStatus::Testing);

        $startedId = $this->taskWith(TaskStatus::Started);

        $this->dispatch(new CreateTaskLogCommand($startedId, CreateTaskLogData::new(text: 'Half way.')));

        $page = $this->get(route('chats.tasks', ['inbox' => $chatId]));

        $items = $page->inertiaProps('items');
        $groups = array_column($items, 'group');

        $this->assertSame(
            ['started', 'testing', 'blocked', 'open', 'completed', 'completed'],
            array_column($groups, 'key'),
        );

        $this->assertSame([false, false, false, false, true, true], array_column($groups, 'isFolded'));
        $this->assertStringStartsWith('Tester · ', $items[0]['line']);
        $this->assertStringNotContainsString('Half way.', $items[0]['line']);
        $this->assertSame('Tester', $items[3]['line']);

        $page->assertInertia(fn (AssertableInertia $inertia) => $inertia
            ->has('layout.openPanel.endedNotice.title')
            ->has('items.0.contextMenu.mark'));
    }

    public function test_the_tab_is_empty_for_a_chat_without_tasks(): void
    {
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 0));
    }

    /**
     * The id of a new task with the status.
     */
    private function taskWith(TaskStatus $status): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $status->value)));

        if ($status->isNot(TaskStatus::Open)) {
            $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: $status, outcome: 'So.')));
        }

        return $task->id;
    }

    /**
     * A chat of the signed-in user with a task docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Task::class, $task->id));

        return [$chatId, $task->id];
    }

    /**
     * The id of a new task the agent started.
     */
    private function startedTaskOf(AgentResource $agent, string $title): string
    {
        return $this->asActor($agent, function () use ($title): string {
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title)));

            $id = Task::query()->newestNumberFirst()->firstOrFail()->id;
            $this->dispatch(new UpdateTaskCommand($id, UpdateTaskData::new(status: TaskStatus::Started)));

            return $id;
        });
    }
}
