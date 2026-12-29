<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Requests\PanelListRequest;
use Domain\Autofill\AutofillDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskLogEvent;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Spatie\LaravelData\Optional;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\FillsListPages;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(TasksIndexPage::class)]
final class TasksIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use FillsListPages;
    use ReadsLiveEvents;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsTasks;

    public function test_the_tasks_show_newest_number_first(): void
    {
        $this->task();

        $newest = $this->task();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Tasks')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.line', 'You · Open'));
    }

    public function test_the_list_says_why_a_task_nobody_can_get_waits(): void
    {
        $this->actor();
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the plug', holder: 'anyone')));

        $this->get('/tasks')->assertInertia(function (AssertableInertia $page): void {
            $items = json_encode($page->toArray()['props']['results']['items'], JSON_THROW_ON_ERROR);

            $this->assertStringContainsString(__('tasks.waits.no_agent'), $items);
        });
    }

    public function test_without_autofill_the_landing_page_offers_no_agent(): void
    {
        $this->actor();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [AutofillDomain::class]))]);

        $this->restartDomains();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('landing.ways', 1)
            ->where('landing.ways.0.title', __('tasks.landing.write.label')));
    }

    public function test_an_empty_list_sends_its_start_page_with_the_ways_to_add(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->where('frame.empty.title', __('tasks.empty_notice.title'))
            ->where('landing.ways.0.title', __('tasks.landing.write.label'))
            ->where('landing.ways.0.line', __('tasks.landing.write.line'))
            ->where('landing.ways.0.action.dialog.key', DialogReferenceData::to(CreateTaskCommand::class)->key)
            ->where('landing.sections', []));
    }

    public function test_the_landing_page_loads_again_for_a_log_line_only_of_a_task_it_shows_as_started(): void
    {
        $started = $this->task();
        $open = $this->task();

        $this->dispatch(new UpdateTaskCommand($started->id, UpdateTaskData::new(status: TaskStatus::Started)));

        $events = $this->liveEventsOf('/tasks', 'landing');
        $logOf = static fn (TaskResource $task): string => ltrim(DataResolver::broadcastNameAt(
            TaskLogEvent::class,
            RecordReference::to(Task::class, $task->id),
        ), '.');

        $this->assertContains($logOf($started), $events);
        $this->assertNotContains($logOf($open), $events);
        $this->assertNotContains(ltrim(DataResolver::broadcastNameOf(TaskEvent::class), '.'), $events);
    }

    public function test_the_landing_page_lists_what_waits_and_what_comes_next(): void
    {
        $open = $this->task();
        $blocked = $this->task();

        $this->dispatch(new BlockTaskCommand($blocked->id, BlockTaskData::new('So.')));

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'landing.line',
                fn (string $line): bool => str_contains($line, __('tasks.landing.line.blocked', ['count' => 1])),
            )
            ->where('landing.sections.0.title', __('tasks.landing.waiting'))
            ->where('landing.sections.0.lines.0.text', 'Fix the socket')
            ->where('landing.sections.0.lines.0.action.href', route('tasks.show', $blocked->id))
            ->where('landing.sections.1.title', __('tasks.landing.next'))
            ->where('landing.sections.1.lines.0.action.href', route('tasks.show', $open->id)));
    }

    public function test_a_section_of_the_landing_page_shows_a_few_tasks_and_counts_them_all(): void
    {
        foreach (range(1, 7) as $_) {
            $this->task();
        }

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.title', __('tasks.landing.next'))
            ->where('landing.sections.0.count', 7)
            ->has('landing.sections.0.lines', 5));
    }

    public function test_the_page_offers_a_new_task_action(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('tasks.actions.label'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateTaskCommand::class)->key));
    }

    public function test_the_page_sends_its_creation_form(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreateTaskCommand::class)->key)
            ->where('frame.forms.0.title', __('tasks.creation_forms.title'))
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateTaskCommand::class))
            ->where('frame.forms.0.fields.0.name', 'title'));
    }

    public function test_a_search_lists_the_tasks_that_hold_its_words(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksApi::class);

        $socket = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'The socket drops.')),
        );

        $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Write the docs', brief: 'Explain the setup.')),
        );

        $this->get('/tasks?search=socket')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $socket->id)
            ->where('filters.search.words', 'socket')
            ->where('results.isBlank', false));
    }

    public function test_the_done_filter_lists_the_tasks_that_ended(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'The socket drops.')),
        );

        $written = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Write the docs', brief: 'Explain the setup.')),
        );

        $this->dispatch(
            new UpdateTaskCommand(
                $written->id,
                UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Written.'),
            ),
        );

        $this->get('/tasks?filter=done')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $written->id)
            ->where('results.items.0.line', 'You · Done')
            ->has('filters.choices', 3)
            ->where('filters.choices.2.isCurrent', true));
    }

    public function test_the_tasks_stand_in_the_sections_of_the_panel_beside_a_chat(): void
    {
        $completed = $this->taskWith(TaskStatus::Completed);
        $olderOpen = $this->task();
        $testing = $this->taskWith(TaskStatus::Testing);
        $started = $this->taskWith(TaskStatus::Started);
        $cancelled = $this->taskWith(TaskStatus::Cancelled);
        $blocked = $this->taskWith(TaskStatus::Blocked);
        $newerOpen = $this->task();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', fn (Collection $items): bool => $items->pluck('key')->all() === [
                $started->id,
                $testing->id,
                $blocked->id,
                $newerOpen->id,
                $olderOpen->id,
                $cancelled->id,
                $completed->id,
            ])
            ->where('results.items.5.section', TaskStatus::Completed->value)
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'label')->all() === [
                __('tasks.status.label.started') => 1,
                __('tasks.status.label.testing') => 1,
                __('tasks.status.label.blocked') => 1,
                __('tasks.status.label.open') => 2,
                __('tasks.status.group.ended') => 2,
            ])
            ->where(
                'results.sections',
                fn (Collection $sections): bool => $sections->where('isFolded', true)->pluck('key')->all() === [
                    TaskStatus::Completed->value,
                ],
            ));
    }

    public function test_a_long_list_shows_the_first_of_each_group_and_more_on_request(): void
    {
        $this->taskWith(TaskStatus::Completed);

        $oldest = $this->task();

        $this->addRecordsLike(Task::class, $oldest->id, 49);

        $openGroup = TaskStatus::Open->value.'.users';

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 6)
            ->where('results.total', 51)
            ->where('results.pager.lastPage', 1)
            ->where('results.groups.0.key', $openGroup)
            ->where('results.groups.0.total', 50)
            ->where('results.groups.0.hiddenCount', 45)
            ->where('results.groups.1.hiddenCount', 0)
            ->where('results.sections.0.total', 50));

        $this->withHeaders([PanelListRequest::PAGE_COUNTS => json_encode([$openGroup => 2])])
            ->get('/tasks')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('results.items', 51)
                ->where('results.items.49.key', $oldest->id)
                ->where('results.groups.0.hiddenCount', 0));
    }

    public function test_what_nobody_has_stands_first_within_its_section(): void
    {
        $free = $this->task();
        $ofViewer = $this->task();

        $this->dispatch(new AssignTaskCommand($free->id, AssignTaskData::new(TaskReceivers::ANYONE)));

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.groups', fn (Collection $groups): bool => $groups->pluck('label')->all() === [
                __('core.list.owner_groups.unassigned'),
                __('core.list.owner_groups.users'),
            ])
            ->where('results.items.0.key', $free->id)
            ->where('results.items.0.line', 'Open · No agent online')
            ->where('results.items.1.key', $ofViewer->id));
    }

    public function test_a_chosen_group_has_no_head_within_a_section(): void
    {
        $this->task();

        $this->get('/tasks?chat=users')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.groups.0.hasHead', false)
            ->where('landing.line', '1 in Users'));
    }

    public function test_a_filter_leaves_only_the_sections_of_what_it_keeps(): void
    {
        $this->task();
        $this->taskWith(TaskStatus::Completed);

        $this->get('/tasks?filter=done')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 1)
            ->where('results.sections.0.key', TaskStatus::Completed->value)
            ->where('results.sections.0.total', 1));
    }

    private function taskWith(TaskStatus $status): TaskResource
    {
        if ($status === TaskStatus::Blocked) {
            return $this->dispatch(new BlockTaskCommand($this->task()->id, BlockTaskData::new('So.')));
        }

        $outcome = $status->isEnded() ? 'Nothing is left to do.' : new Optional();
        $data = UpdateTaskData::new(status: $status, outcome: $outcome);

        return $this->dispatch(new UpdateTaskCommand($this->task()->id, $data));
    }
}
