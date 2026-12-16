<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Live\LiveGroup;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;
use Inertia\Testing\AssertableInertia;

#[PageTest(TaskShowPage::class)]
final class TaskShowPageTest extends EngineTestCase
{
    private const string OUTCOME = 'Fixed.';

    public function test_the_task_shows_beside_the_list_with_its_log(): void
    {
        $task = $this->task();

        $this->actor();

        $this->domain(TasksApi::class)->createLog($task->id, CreateTaskLogData::from(['text' => 'Started.']));

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $task->id)
            ->where('frame.slotComponent.path', 'components/reader/TaskReader')
            ->where('reader.meta', __('tasks.from_task.with_meta', ['number' => $task->number]))
            ->where('reader.title', 'Fix the socket')
            ->where('reader.state.label', 'Open')
            ->where('reader.menu.groups.0.items.0.label', 'Start')
            ->where('reader.menu.groups.0.items.0.action.page.href', ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Started]))
            ->where('reader.icon', 'todos')
            ->where('reader.sections.0.title', __('tasks.reader.brief'))
            ->where('reader.sections.0.lines.0.text', 'It drops.')
            ->where('timeline.title', __('tasks.reader_log'))
            ->where('timeline.days.0.label', __('tasks.reader.today'))
            ->where('timeline.days.0.entries.0.text', 'Started.')
            ->where('timeline.days.0.entries.0.isImportant', false)
            ->has('reader.facts', 1)
            ->where('reader.fields.0.label', __('tasks.reader.added'))
            ->where('reader.fields.1.label', __('tasks.reader.changed')));
    }

    public function test_the_task_and_its_list_are_read_again_after_each_event_of_a_task(): void
    {
        $task = $this->task();

        $this->actor();

        $page = $this->get("/tasks/{$task->id}")->viewData('page');

        foreach ([
            'reader',
            'results',
            'frame',
        ] as $value) {
            $listeners = json_encode($page['liveProps'][$value], JSON_THROW_ON_ERROR);

            $this->assertStringContainsString(LiveGroup::nameOf(TaskEvent::class), $listeners);
        }
    }

    public function test_the_finish_form_of_a_started_task_ends_it_with_its_outcome(): void
    {
        $task = $this->task();

        $this->actor();

        $this->domain(TasksApi::class)->update($task->id, UpdateTaskData::from(['status' => TaskStatus::Started]));

        $forms = $this->get("/tasks/{$task->id}")->inertiaProps('reader.menu.forms');
        $finish = array_find($forms, static fn (array $form): bool => $form['dialog'] === 'tasks.finish');

        $this->from("/tasks/{$task->id}")->post($finish['url'], ['outcome' => self::OUTCOME])->assertRedirect("/tasks/{$task->id}");

        $ended = Task::query()->findOrFail($task->id);

        $this->assertSame(TaskStatus::Completed, $ended->status);
        $this->assertSame(self::OUTCOME, $ended->outcome->get());
    }

    public function test_an_unknown_task_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/tasks/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
