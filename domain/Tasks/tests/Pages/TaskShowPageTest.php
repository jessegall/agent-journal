<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Live\LiveGroup;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Screens\PageAboveReader;
use App\Http\Support\SafeMarkdown;
use App\Http\Support\ViewerTimeZone;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\TaskLogView;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\TaskStatusAction;
use Domain\Tasks\Jobs\OpenTaskAtTime;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(TaskShowPage::class)]
final class TaskShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsInbox;
    use SeedsTasks;

    private const string OUTCOME = 'Fixed.';

    public function test_the_open_page_of_a_deleted_task_learns_that_its_list_stands_above_it(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
        $uri = "/tasks/{$task->id}?search=socket";
        $page = $this->get($uri)->inertiaPage();

        $this->dispatch(new DeleteTaskCommand($task->id));

        $this->withExceptionHandling()->get($uri)->assertNotFound()->assertHeaderMissing(PageAboveReader::HEADER);

        $this->withHeaders([
            Header::INERTIA => 'true',
            Header::VERSION => $page['version'],
            Header::PARTIAL_COMPONENT => $page['component'],
            Header::PARTIAL_ONLY => 'reader',
        ])->get($uri)->assertNotFound()->assertHeader(PageAboveReader::HEADER, '/tasks?search=socket');
    }

    public function test_a_blocked_task_says_why_and_what_it_waits_for(): void
    {
        $task = $this->task();
        $other = $this->task();
        $data = BlockTaskData::new('Needs the socket', ["task:{$other->id}"]);

        $this->dispatch(new BlockTaskCommand($task->id, $data));

        $this->get("/tasks/{$task->id}")->assertInertia(function (AssertableInertia $page) use ($other): void {
            $reader = json_encode($page->toArray()['props']['reader'], JSON_THROW_ON_ERROR);

            $this->assertStringContainsString('Needs the socket', $reader);
            $this->assertStringContainsString(__('tasks.waits.task.line', ['number' => $other->number]), $reader);
        });
    }

    public function test_a_blocked_task_with_an_assignee_says_why_once_and_asks_for_no_assignee(): void
    {
        $task = $this->task();

        $this->actor();

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: TaskStatus::Started)));
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Waits for the new key.', [])));

        $this->assertTrue(Task::query()->findOrFail($task->id)->holder_actor_id->isDefined());

        $this->get("/tasks/{$task->id}")->assertInertia(function (AssertableInertia $page): void {
            $reader = json_encode($page->toArray()['props']['reader'], JSON_THROW_ON_ERROR);

            $this->assertSame(1, substr_count($reader, 'Waits for the new key.'));
            $this->assertStringNotContainsString(__('tasks.holder.needed'), $reader);
        });
    }

    public function test_the_time_a_task_waits_for_is_written_in_the_zone_of_who_looks(): void
    {
        Queue::fake([OpenTaskAtTime::class]);

        $task = $this->task();

        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Later.', until: '2030-01-01T10:00:00+00:00')));

        $this->withUnencryptedCookie(ViewerTimeZone::COOKIE, 'Asia/Tokyo')
            ->get("/tasks/{$task->id}")
            ->assertInertia(function (AssertableInertia $page): void {
                $reader = json_encode($page->toArray()['props']['reader'], JSON_THROW_ON_ERROR);

                $this->assertStringContainsString(__('tasks.waits.time.line', ['time' => '1 Jan 19:00']), $reader);
            });
    }

    public function test_the_page_of_a_task_follows_only_that_task(): void
    {
        $task = $this->task();

        $this->actor();

        $live = $this->get("/tasks/{$task->id}")->viewData('page')['liveProps'];

        foreach ([
            'reader' => 'TaskRecordEvent',
            'timeline' => 'TaskEvent',
        ] as $name => $event) {
            $events = $live[$name]['listeners'][0]['events'];

            $this->assertContains(".{$event}@task:{$task->id}", $events);
            $this->assertNotContains(".{$event}", $events);
        }

        $events = $live['reader']['listeners'][0]['events'];

        foreach (['.CommentEvent', '.AgentEvent', '.ProjectEvent'] as $anyRecord) {
            $this->assertNotContains($anyRecord, $events);
        }
    }

    public function test_the_task_shows_beside_the_list_with_its_log(): void
    {
        $task = $this->task();

        $this->actor();

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Started.')));

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $task->id)
            ->where('landing', null)
            ->where('detail.component.path', 'components/reader/TaskReader')
            ->where('reader.meta', __('tasks.from_task.with_meta', ['number' => $task->number]))
            ->where('reader.title', 'Fix the socket')
            ->where('reader.state.label', __('tasks.status.label.open'))
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', 'Start')
                    ->where(
                        'groups.0.items.0.action.page.href',
                        ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Started]),
                    )
            ))
            ->where('reader.icon', 'todos')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('It drops.'))
            ->where('timeline.title', __('tasks.reader_log'))
            ->where('timeline.entries.0.text', 'Started.')
            ->where('timeline.entries.0.isImportant', false)
            ->where('timeline.hasImportant', false)
            ->has('reader.facts', 0)
            ->where('reader.hasFoldedBody', true)
            ->has('recordSettings.0.choices', 4)
            ->where('recordSettings.0.mark', 'priority')
            ->where('recordSettings.0.choices.0.label', __('tasks.priority.label.critical'))
            ->where('recordSettings.0.choices.2.isCurrent', true)
            ->where('recordSettings.1.choices.4.line', __('tasks.complexity.line.5'))
            ->where('reader.fields.0.label', __('tasks.reader.added'))
            ->where('reader.fields.1.label', __('tasks.reader.changed')));
    }

    public function test_a_record_a_line_of_the_log_names_by_its_id_is_a_link_with_its_number(): void
    {
        $task = $this->task();

        $this->actor();

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: "As task:{$task->id}.")));

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('timeline.entries.0.text', "As [task {$task->number}](".route('tasks.show', $task->id).').'));
    }

    public function test_a_long_log_shows_its_newest_lines_and_says_how_many_more_to_ask_for(): void
    {
        $task = $this->task();

        $this->actor();

        foreach (['Started.', 'Halfway.', 'Done.'] as $text) {
            $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: $text)));
        }

        $this->get("/tasks/{$task->id}?lines=2")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('timeline.count', 3)
            ->has('timeline.entries', 2)
            ->where('timeline.entries.0.text', 'Done.')
            ->where('timeline.nextLineCount', 2 + TaskLogView::LINES_PER_STEP));

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('timeline.entries', 3)
            ->where('timeline.nextLineCount', null));
    }

    public function test_the_log_can_show_its_important_lines_only(): void
    {
        $task = $this->task();

        $this->actor();

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Started.')));

        $this->dispatch(
            new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'The socket is gone.', isImportant: true)),
        );

        $this->get("/tasks/{$task->id}?important=1")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('timeline.isImportantOnly', true)
            ->where('timeline.count', 2)
            ->has('timeline.entries', 1)
            ->where('timeline.entries.0.text', 'The socket is gone.'));
    }

    public function test_the_task_and_its_list_are_read_again_after_each_event_of_a_task(): void
    {
        $task = $this->task();

        $this->actor();

        $page = $this->get("/tasks/{$task->id}")->viewData('page');

        foreach (['reader', 'results'] as $value) {
            $listeners = json_encode($page['liveProps'][$value], JSON_THROW_ON_ERROR);

            $this->assertStringContainsString(LiveGroup::nameOf(TaskRecordEvent::class), $listeners);
        }

        // What stands around the list stays the same, and the landing page is not seen beside a task.
        $this->assertArrayNotHasKey('frame', $page['liveProps']);
        $this->assertArrayNotHasKey('landing', $page['liveProps']);
    }

    public function test_the_finish_form_of_a_started_task_ends_it_with_its_outcome(): void
    {
        $task = $this->task();

        $this->actor();

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: TaskStatus::Started)));

        $forms = $this->menuOn($this->get("/tasks/{$task->id}"))['forms'];

        $finish = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(TaskStatusAction::class)
                ->for('finish')
                ->key,
        );

        $this->from("/tasks/{$task->id}")
            ->post($finish['url'], ['outcome' => self::OUTCOME])
            ->assertRedirect("/tasks/{$task->id}");

        $ended = Task::query()->findOrFail($task->id);

        $this->assertSame(TaskStatus::Completed, $ended->status);
        $this->assertSame(self::OUTCOME, $ended->outcome->get());
    }

    public function test_the_delete_of_a_task_stands_last_in_its_menu_and_asks_first(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
        $delete = array_last($this->menuOn($this->get("/tasks/{$task->id}"))['groups']);

        $this->assertSame(MenuGroupData::DELETE, $delete['key']);
        $this->assertSame(__('tasks.actions.delete_question'), $delete['items'][0]['action']['page']['confirm']);
    }

    public function test_an_unknown_task_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/tasks/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}
