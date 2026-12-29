<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use App\Http\Support\SafeMarkdown;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Dialogs\AddPhaseTaskDialog;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanShowPage::class)]
final class PlanShowPageTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;
    use StartsPlans;

    public function test_the_plan_shows_with_its_phases_and_their_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->get("/plans/{$plan->id}");
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(19, count($queries));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $plan->id)
            ->where('reader.meta', __('plans.from_plan.with_meta', ['number' => $plan->number]))
            ->where('reader.title', 'Ship it')
            ->missing('reader.state')
            ->where('reader.facts.0', 'Draft · 0 done · 1')
            ->where('reader.icon', 'flag')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('Release 6.'))
            ->where('detail.component.path', 'components/reader/PlanReader')
            ->where('phases.phases.0.title', 'Build')
            ->where('phases.phases.0.goal', 'It runs.')
            ->where('phases.phases.0.isCurrent', false)
            ->where('phases.phases.0.progress.total', 1)
            ->where('phases.phases.0.tasks.0.text', "Task {$task->number} · Fix the socket")
            ->where(
                'reader.menu',
                static fn (mixed $menu): bool => ! str_contains((string) json_encode($menu), 'Approve'),
            ));
    }

    public function test_a_record_the_brief_or_a_goal_names_by_its_id_is_a_link_with_its_number(): void
    {
        $task = $this->task();
        $written = "First **task:{$task->id}**.";
        $shown = "First **[task {$task->number}](".route('tasks.show', $task->id).')**.';
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: $written)));

        $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: $written)));

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf($shown))
            ->where('phases.phases.0.goal', $shown));
    }

    public function test_a_phase_offers_add_task_and_the_page_holds_no_list_of_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $this->task();
        $dialog = DialogReferenceData::forRecord(AddPhaseTaskDialog::class, $phase->id);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.addTask.dialog.key', $dialog->key)
            ->missing('phases.forms'));
    }

    public function test_a_plan_says_how_it_stands_and_marks_the_phase_now_once_it_is_approved(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $this->task()->id));
        $this->approvePlan($plan->id);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.facts.0', 'Approved · 0 done · 1')
            ->where('phases.phases.0.isCurrent', true));
    }

    public function test_the_phases_count_only_the_tasks_that_are_still_there_as_they_are_now(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $finished = $this->task();
        $deleted = $this->task();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $finished->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $deleted->id));

        $this->dispatch(new UpdateTaskCommand($finished->id, UpdateTaskData::new(status: TaskStatus::Completed)));

        $this->dispatch(new DeleteTaskCommand($deleted->id));

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.progress.done', 1)
            ->where('phases.phases.0.progress.total', 1)
            ->where('phases.phases.0.isFinished', true)
            ->where('phases.phases.0.isCurrent', false)
            ->has('phases.phases.0.tasks', 1));
    }

    public function test_reloading_the_phases_shows_a_task_that_just_entered_testing(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $this->get(route('plans.show', $plan->id))->assertInertia(function (AssertableInertia $page) use ($task): void {
            $page->where('phases.phases.0.progress.testing', 0);

            $data = UpdateTaskData::new(status: TaskStatus::Testing);
            $this->dispatch(new UpdateTaskCommand($task->id, $data));

            $page->reloadOnly('phases', fn (AssertableInertia $reload) => $reload
                ->where('phases.phases.0.progress.done', 0)
                ->where('phases.phases.0.progress.testing', 1)
                ->where('phases.phases.0.progressLine', '0 done · 1 testing · 1')
                ->where('phases.phases.0.isFinished', false));
        });
    }

    public function test_the_phases_are_read_again_for_the_tasks_of_the_plan_alone(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $other = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $page = $this->get(route('plans.show', $plan->id))->viewData('page');
        $events = $page['liveProps']['phases']['listeners'][0]['events'];

        $this->assertEqualsCanonicalizing([".PlanEvent@plan:{$plan->id}", ".TaskEvent@task:{$task->id}"], $events);
        $this->assertNotContains(".TaskEvent@task:{$other->id}", $events);
    }

    public function test_the_plan_offers_its_tasks_in_the_tasks_list(): void
    {
        $plan = $this->plan();
        $groups = $this->get("/plans/{$plan->id}")->inertiaProps('reader.menu.groups');
        $items = array_merge(...array_column($groups, 'items'));
        $label = __('plans.actions.show_tasks');
        $show = array_find($items, static fn (array $item): bool => $item['label'] === $label);

        $this->assertSame(route('plans.tasks', $plan->id), $show['action']['page']['href']);
    }
}
