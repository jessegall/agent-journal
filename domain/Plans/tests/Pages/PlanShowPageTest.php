<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\SafeMarkdown;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(PlanShowPage::class)]
final class PlanShowPageTest extends EngineTestCase
{
    use StartsPlans;

    public function test_the_plan_shows_with_its_phases_and_their_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $plan->id)
            ->where('reader.meta', __('plans.from_plan.with_meta', ['number' => $plan->number]))
            ->where('reader.title', 'Ship it')
            ->missing('reader.state')
            ->where('reader.facts.0', 'Draft · 0 of 1 tasks done')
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

    public function test_a_phase_offers_add_task_and_its_form_adds_an_open_task(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $address = ReaderActionAddress::of(AddPhaseTaskCommand::class, $plan->id, ['phase' => $phase->id]);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'phases.phases.0.addTask.dialog.key',
                DialogReferenceData::to(AddPhaseTaskCommand::class)->for($phase->id)->key,
            )
            ->where(
                'phases.forms.0.dialog.key',
                DialogReferenceData::to(AddPhaseTaskCommand::class)->for($phase->id)->key,
            )
            ->where('phases.forms.0.url', $address)
            ->where('phases.forms.0.fields.0.options.0.value', $task->id));

        $this->post($address, ['task' => $task->id]);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.progress.total', 1));
    }

    public function test_a_phase_does_not_offer_a_task_the_plan_already_holds(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $planned = $this->task();
        $free = $this->task();
        $address = ReaderActionAddress::of(AddPhaseTaskCommand::class, $plan->id, ['phase' => $phase->id]);

        $this->post($address, ['task' => $planned->id]);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('phases.forms.0.fields.0.options', 1)
            ->where('phases.forms.0.fields.0.options.0.value', $free->id));
    }

    public function test_a_plan_says_how_it_stands_and_marks_the_phase_now_once_it_is_approved(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $this->task()->id));
        $this->approvePlan($plan->id);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.facts.0', 'Approved · 0 of 1 tasks done')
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
                ->where('phases.phases.0.isFinished', false));
        });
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

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
