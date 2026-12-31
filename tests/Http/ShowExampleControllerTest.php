<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\Controllers\ShowExampleController;
use App\Http\Menus\Enums\MenuReplyStatus;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowExampleController::class)]
final class ShowExampleControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_the_example_is_drawn_by_the_page_itself_under_a_bar_with_the_way_back(): void
    {
        $this->actor();

        $this->get('/examples/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('example.closeHref', '/tasks')
            ->where('frame.title', __('tasks.title'))
            ->where('results.isBlank', false)
            ->has('results.items', 10)
            ->where('results.items.1.key', 'example:sold-out')
            ->where('results.items.1.href', '/examples/tasks/sold-out')
            ->where('selectedKey', null)
            ->has('landing.sections', 4)
            ->where('navigationCurrent', static fn ($keys): bool => count($keys) > 0));
    }

    public function test_a_made_up_record_opens_beside_the_list(): void
    {
        $this->actor();

        $this->get('/examples/tasks/sold-out')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', 'example:sold-out')
            ->where('detail.component.path', 'components/reader/TaskReader')
            ->where('reader.title', __('tasks.example.sold-out.title'))
            ->has('timeline.entries', 4)
            ->has('recordActions.actions')
            ->has('recordSettings', 2)
            ->where('landing', null));
    }

    public function test_a_key_the_example_does_not_have_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/examples/tasks/nothing')->assertNotFound();
        $this->get('/examples/nothing')->assertNotFound();
    }

    public function test_the_menu_of_a_made_up_record_offers_what_that_of_a_task_does(): void
    {
        $this->actor();

        $menu = static fn (string $mark): string => '/examples/tasks?'.http_build_query([
            MenuReplyResolver::TARGET => $mark,
            MenuReplyResolver::OPENING => 'o-1',
        ]);

        $this->get($menu('record/example:sold-out'))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.opening', 'o-1')
                ->where('menuReply.status', MenuReplyStatus::Ready->value)
                ->where('menuReply.menu.groups.0.items.0.label', __('tasks.status_action.label.finish_task'))));

        $this->get($menu('record/example:nothing'))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.status', MenuReplyStatus::Unavailable->value)));
    }

    public function test_an_empty_page_names_its_example_and_so_does_its_menu_once_it_has_records(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->where('frame.exampleHref', '/examples/tasks')
            ->missing('example'));

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the plug', holder: 'anyone')));

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', false)
            ->where('frame.menu.groups', static fn ($groups): bool => $groups->contains('key', 'example')));
    }

    public function test_a_page_without_an_example_names_none(): void
    {
        $this->actor();

        $this->get('/notes')->assertInertia(fn (AssertableInertia $page) => $page->where('frame.exampleHref', null));
    }

    public function test_opening_it_asks_the_database_nothing_beyond_what_the_empty_page_asks(): void
    {
        $this->actor();
        $this->get('/tasks');

        $empty = array_unique($this->tablesAskedBy(fn () => $this->get('/tasks')->assertOk()));
        $example = array_unique($this->tablesAskedBy(fn () => $this->get('/examples/tasks')->assertOk()));
        $opened = array_unique($this->tablesAskedBy(fn () => $this->get('/examples/tasks/sold-out')->assertOk()));

        $this->assertSame([], array_values(array_diff([...$example, ...$opened], $empty)));
        $this->assertSame([], $this->queriesOn('tasks', fn () => $this->get('/examples/tasks/sold-out')->assertOk()));
        $this->assertSame(0, Task::query()->count());
    }
}
