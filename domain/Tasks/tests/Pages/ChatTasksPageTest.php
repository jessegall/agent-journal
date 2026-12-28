<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Live\LiveGroup;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Tests\Support\OpenChatPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsPanelLists;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject(ChatTasksPage::class)]
final class ChatTasksPageTest extends EngineTestCase
{
    use ReadsPanelLists;
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_the_tab_lists_the_docked_tasks_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ], absolute: false);

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatTasksPage::class)->key)
            ->has('items.items', 1)
            ->where('items.items.0.href', $panelAddress)
            ->where('items.items.0.settings', [])
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_a_row_shows_the_priority_only_when_it_is_high_or_critical(): void
    {
        [$chatId] = $this->dockedChat();
        $data = CreateTaskData::new(title: 'Outage', brief: 'Down.', priority: TaskPriority::Critical->value);
        $critical = $this->dispatch(new CreateTaskCommand($data));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Task::class, $critical->id));

        $page = $this->get(route('chats.tasks', ['inbox' => $chatId]));
        $items = collect($page->inertiaProps('items.items'))->keyBy('label');

        $this->assertSame(['priority'], array_column($items['Outage']['settings'], 'mark'));
        $this->assertSame([], $items['Socket']['settings']);
    }

    public function test_the_started_task_the_agent_last_wrote_on_stands_above_the_list(): void
    {
        $user = $this->actor();
        $host = $this->host();
        $chatId = $this->openInbox('Talk', [$user, $host])->id;

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask', null));

        $written = $this->startedTaskOf($host, 'Written on');

        $this->travel(5)->minutes();
        $this->startedTaskOf($host, 'Started later');

        $this->travel(5)->minutes();

        $this->asActor($host, fn (): mixed => $this->dispatch(
            new CreateTaskLogCommand($written, CreateTaskLogData::new(text: 'Half way')),
        ));

        $taskHref = route('chats.tasks.show', ['inbox' => $chatId, 'record' => $written]);

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask.key', $written)
            ->missing('currentTask.logText')
            ->has('currentTask.startedAt')
            ->where('currentTask.href', $taskHref)
            ->has('currentTask.others', 0));
    }

    #[TimeLimit(seconds: 5, reason: 'Replays native subagent hooks to start a subagent in the chat.')]
    public function test_the_task_of_a_working_child_stands_above_the_list_while_the_agent_has_none(): void
    {
        $user = $this->actor();
        $host = $this->host();
        $chatId = $this->openInbox('Talk', [$user, $host])->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');

        $child = Agent::query()->inSubject(InboxSubject::of($chatId))->newestNumberFirst()->firstOrFail()->asResource();
        $task = $this->startedTaskOf($child, 'Done by the subagent');

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('currentTask.key', $task)
            ->where('currentTask.agentName', $child->name));

        $this->play($runId, 'claude', 'subagent stop');

        $shown = $this->get(route('chats.tasks', ['inbox' => $chatId]))->inertiaProps('currentTask');

        $this->assertNotSame($child->name, $shown['agentName'] ?? null, 'An agent that is done works on nothing.');
    }

    public function test_the_tab_and_its_record_are_read_again_only_when_their_own_task_changes(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $list = $this->get(route('chats.tasks', ['inbox' => $chatId]))->viewData('page');

        $uri = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ], absolute: false);

        $record = $this->get($uri)->viewData('page');

        $ofItsTask = '.'.LiveGroup::listenedNameAt(TaskEvent::class, RecordReference::to(Task::class, $recordId));

        foreach ([
            $list['liveProps']['items'],
            $record['liveProps']['record'],
            $record['liveProps']['timeline'],
        ] as $piece) {
            $events = array_merge(...array_column($piece['listeners'], 'events'));

            $this->assertContains($ofItsTask, $events);
            $this->assertNotContains('.'.LiveGroup::nameOf(TaskEvent::class), $events);
        }
    }

    public function test_the_current_task_is_read_again_only_when_a_task_of_an_agent_of_the_chat_changes(): void
    {
        $host = $this->host();
        $members = [$this->actor(), $host];
        $chatId = $this->openInbox('Talk', $members)->id;
        $page = OpenChatPage::open($this, route('chats.tasks', ['inbox' => $chatId]));

        $this->assertNotContains(
            'currentTask',
            $page->readsFor(fn (): mixed => $this->startedTaskOf($this->host(), 'Elsewhere')),
        );
        $this->assertContains(
            'currentTask',
            $page->readsFor(fn (): mixed => $this->startedTaskOf($host, 'Written on')),
        );
        $this->assertSame('Written on', $page->props['currentTask']['title']);
    }

    public function test_the_tab_is_not_read_again_for_a_message_or_a_command(): void
    {
        [$chatId] = $this->dockedChat();

        $page = $this->get(route('chats.tasks', ['inbox' => $chatId]))->viewData('page');
        $listeners = json_encode($page['liveProps']['items'], JSON_THROW_ON_ERROR);

        foreach ([LinkEvent::class, DockItemEvent::class] as $changes) {
            $inTheChat = LiveGroup::listenedNameAt($changes, RecordReference::to(Inbox::class, $chatId));

            $this->assertStringContainsString(json_encode('.'.$inTheChat, JSON_THROW_ON_ERROR), $listeners);
            $this->assertStringNotContainsString(
                json_encode('.'.LiveGroup::nameOf($changes), JSON_THROW_ON_ERROR),
                $listeners,
            );
        }

        foreach ([InboxEvent::class, MessageEvent::class, ProcessEvent::class] as $changesNothing) {
            $this->assertStringNotContainsString(LiveGroup::nameOf($changesNothing), $listeners);
        }
    }

    public function test_the_tab_lists_the_tasks_made_or_named_in_the_chat_also_without_a_card(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Elsewhere')));

        $named = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Named')));

        $this->domain(InboxesApi::class)->send($chatId, "Look at task {$named->number}.");

        $this->workInRun($user, $chatId);

        $made = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Made')));

        $this->domain(ChatApi::class)->undockRecord(RecordReference::to(Task::class, $made->id));

        $items = $this->get(route('chats.tasks', ['inbox' => $chatId]))->inertiaProps('items.items');

        $this->assertEqualsCanonicalizing([$named->id, $made->id], array_column($items, 'key'));
    }

    public function test_the_tasks_stand_in_the_groups_of_their_status_with_the_ended_ones_folded(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->workInRun($user, $chatId);

        $this->taskWith(TaskStatus::Cancelled);
        $this->taskWith(TaskStatus::Open);
        $this->taskWith(TaskStatus::Blocked);
        $this->taskWith(TaskStatus::Completed);
        $this->taskWith(TaskStatus::Testing);

        $startedId = $this->taskWith(TaskStatus::Started);

        $this->dispatch(new CreateTaskLogCommand($startedId, CreateTaskLogData::new(text: 'Half way.')));

        $page = $this->get(route('chats.tasks', ['inbox' => $chatId]));

        $items = $page->inertiaProps('items.items');
        $groups = array_column($items, 'group');

        $this->assertSame(
            ['started', 'testing', 'blocked', 'open', 'completed', 'completed'],
            array_column($groups, 'key'),
        );

        $this->assertSame([false, false, false, false, true, true], array_column($groups, 'isFolded'));
        $this->assertSame([false, false, false, false, true, true], array_column($items, 'hasEnded'));
        $this->assertStringStartsWith('Tester · ', $items[0]['line']);
        $this->assertStringNotContainsString('Half way.', $items[0]['line']);
        $this->assertSame('Tester', $items[3]['line']);

        $page->assertInertia(fn (AssertableInertia $inertia) => $inertia
            ->has('openPanel.endedNotice.title')
            ->has('items.items.0.contextMenu.mark'));
    }

    public function test_a_group_shows_its_first_tasks_and_a_live_read_keeps_the_older_ones_that_were_loaded(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->workInRun($user, $chatId);

        $openIds = array_map(fn (): string => $this->taskWith(TaskStatus::Open), range(1, 12));
        $startedId = $this->taskWith(TaskStatus::Started);

        $first = $this->listRead($chatId);

        $this->assertSame([$startedId, ...array_slice($openIds, 0, 10)], $first['keys']);
        $this->assertSame($first['keys'], array_column($first['items'], 'key'));
        $this->assertSame([TaskStatus::Started->value => 0, TaskStatus::Open->value => 2], $first['olderCounts']);

        $renamed = array_last($openIds);
        $change = UpdateTaskData::new(title: 'Renamed');

        $this->dispatch(new UpdateTaskCommand($renamed, $change));

        $pages = [TaskStatus::Open->value => 2];
        $read = $this->listRead($chatId, $pages);

        $this->assertSame([$startedId, ...$openIds], array_column($read['items'], 'key'));
        $this->assertSame('Renamed', array_last($read['items'])['label']);
        $this->assertSame([TaskStatus::Started->value => 0, TaskStatus::Open->value => 0], $read['olderCounts']);

        $older = $this->listRead($chatId, $pages, $first['items']);

        $this->assertSame([$startedId, ...$openIds], $older['keys']);
        $this->assertSame(array_slice($openIds, 10), array_column($older['items'], 'key'));
    }

    public function test_a_read_brings_only_the_task_that_changed_and_says_where_a_moved_and_a_deleted_one_went(): void
    {
        $this->freezeSecond();

        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->workInRun($user, $chatId);

        [$first, $second, $third] = array_map(fn (): string => $this->taskWith(TaskStatus::Open), range(1, 3));

        $address = route('chats.tasks', ['inbox' => $chatId]);
        $page = $this->openWhole($address);
        $read = fn (array $held): array => $this->readListOf($page, $address, 'items', $held, []);

        $held = $read([])['items'];

        $this->assertSame([], $read($held)['items']);

        $this->dispatch(new UpdateTaskCommand($second, UpdateTaskData::new(title: 'Renamed')));

        $renamed = $read($held);

        $this->assertSame(['Renamed'], array_column($renamed['items'], 'label'));
        $this->assertSame([$first, $second, $third], $renamed['keys']);

        $this->dispatch(new UpdateTaskCommand($third, UpdateTaskData::new(status: TaskStatus::Started)));

        $moved = $read([...$held, ...$renamed['items']]);

        $this->assertSame([$third], array_column($moved['items'], 'key'));
        $this->assertSame(TaskStatus::Started->value, $moved['items'][0]['group']['key']);
        $this->assertSame([$third, $first, $second], $moved['keys']);

        $this->dispatch(new DeleteTaskCommand($first));

        $left = $read([...$held, ...$renamed['items'], ...$moved['items']]);

        $this->assertSame([], $left['items']);
        $this->assertSame([$third, $second], $left['keys']);
    }

    public function test_a_held_task_is_read_again_once_the_words_for_its_last_change_are_no_longer_true(): void
    {
        $this->freezeSecond();

        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->workInRun($user, $chatId);

        $this->taskWith(TaskStatus::Open);

        $startedId = $this->taskWith(TaskStatus::Started);
        $held = $this->listRead($chatId)['items'];

        $this->travel(2)->minutes();

        $this->assertSame([$startedId], array_column($this->listRead($chatId, held: $held)['items'], 'key'));
    }

    public function test_only_the_shown_tasks_are_read_whole_and_ten_times_as_many_take_no_more_queries(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->addTasks($user, $chatId, 18);

        [$wholeCount, $queryCount] = $this->costOfListRead($chatId);

        $this->assertSame(20, $wholeCount);

        $this->addTasks($user, $chatId, 162);

        [$wholeCount, $queryCountOfMore] = $this->costOfListRead($chatId);

        $this->assertSame(20, $wholeCount);
        $this->assertSame($queryCount, $queryCountOfMore);
    }

    public function test_the_tab_is_empty_for_a_chat_without_tasks(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->get(route('chats.tasks', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 0));
    }

    /**
     * Adds this many open tasks of the actor to the chat, and as many that are done, straight to the store as there are
     * so many.
     */
    #[WritesRecords('more tasks than a test has time to make one by one')]
    private function addTasks(Actor $actor, string $chatId, int $count): void
    {
        $from = (int) Task::query()->max('number');
        $actorId = $actor->actorId();
        $chat = RecordReference::to(Inbox::class, $chatId);
        $tasks = [];
        $links = [];

        foreach (range(1, 2 * $count) as $offset) {
            $task = RecordReference::to(Task::class, (string) Str::ulid());
            $status = $offset % 2 === 0 ? TaskStatus::Open : TaskStatus::Completed;
            $metadata = ['actor_id' => $actorId, 'created_at' => now(), 'updated_at' => now()];

            $tasks[] = [
                ...$metadata,
                'id' => $task->id,
                'number' => $from + $offset,
                'title' => 'Many',
                'status' => $status->value,
            ];

            $links[] = [
                ...$metadata,
                'id' => (string) Str::ulid(),
                'source_type' => $chat->type,
                'source_id' => $chat->id,
                'target_type' => $task->type,
                'target_id' => $task->id,
            ];
        }

        DB::table('tasks')->insert($tasks);
        DB::table('record_links')->insert($links);
    }

    /**
     * How many tasks a read of the list takes whole from the store, and how many queries it makes.
     *
     * @param  string  $chatId
     * @return array{int, int}
     */
    private function costOfListRead(string $chatId): array
    {
        $wholeCount = 0;

        Event::listen('eloquent.retrieved: '.Task::class, static function (Task $task) use (&$wholeCount): void {
            $wholeCount += (int) array_key_exists('brief', $task->getAttributes());
        });

        $address = route('chats.tasks', ['inbox' => $chatId]);
        $page = $this->openWhole($address);

        $wholeCount = 0;

        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->readListOf($page, $address, 'items', [], []);

        DB::disableQueryLog();

        Event::forget('eloquent.retrieved: '.Task::class);

        return [$wholeCount, count(DB::getQueryLog())];
    }

    /**
     * The list a live read of the tab brings, sent with how many pages of each group the panel shows and the items it
     * holds.
     *
     * @param  string  $chatId
     * @param  array<string, int>  $pageCounts
     * @param  list<array<string, mixed>>  $held
     * @return array{items: list<array<string, mixed>>, keys: list<string>, olderCounts: array<string, int>}
     */
    private function listRead(string $chatId, array $pageCounts = [], array $held = []): array
    {
        return $this->readListAgain(route('chats.tasks', ['inbox' => $chatId]), 'items', $held, $pageCounts);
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
        $chatId = $this->openInbox('Talk', [$user])->id;

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Task::class, $task->id));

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
