<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Autofill\AutofillDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Resources\TaskResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(TasksIndexPage::class)]
final class TasksIndexPageTest extends EngineTestCase
{
    public function test_the_tasks_show_newest_number_first(): void
    {
        $this->task();

        $newest = $this->task();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Tasks')
            ->where('landing.title', 'Tasks')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.line', 'Open'));
    }

    public function test_without_autofill_the_landing_page_offers_no_agent(): void
    {
        $this->actor();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [AutofillDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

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

    public function test_the_landing_page_lists_what_waits_and_what_comes_next(): void
    {
        $open = $this->task();
        $blocked = $this->task();

        $this->dispatch(new UpdateTaskCommand($blocked->id, UpdateTaskData::new(status: TaskStatus::Blocked)));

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

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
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
            ->where('results.items.0.line', 'Done')
            ->has('filters.choices', 3)
            ->where('filters.choices.2.isCurrent', true));
    }
}
