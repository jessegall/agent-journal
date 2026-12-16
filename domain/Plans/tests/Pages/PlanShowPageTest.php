<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\Attributes\WritesRows;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

#[PageTest(PlanShowPage::class)]
final class PlanShowPageTest extends EngineTestCase
{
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
            ->where('reader.state.label', 'Draft')
            ->where('reader.facts.0', '0 of 1 tasks done')
            ->where('reader.icon', 'flag')
            ->where('reader.body', 'Release 6.')
            ->where('frame.slotComponent.path', 'components/reader/PlanReader')
            ->where('phases.phases.0.title', 'Build')
            ->where('phases.phases.0.goal', 'It runs.')
            ->where('phases.phases.0.isCurrent', true)
            ->where('phases.phases.0.total', 1)
            ->where('phases.phases.0.tasks.0.text', "Task {$task->number} · Fix the socket")
            ->where('reader.menu.groups.0.items.0.label', 'Start'));
    }

    public function test_a_phase_offers_add_task_and_its_form_adds_an_open_task(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $address = ReaderActionAddress::of(AddPhaseTaskCommand::class, $plan->id, ['phase' => $phase->id]);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.addTask.dialog', "plans.phase-task.{$phase->id}")
            ->where('phases.forms.0.dialog', "plans.phase-task.{$phase->id}")
            ->where('phases.forms.0.url', $address)
            ->where('phases.forms.0.fields.0.options.0.value', $task->id));

        $this->post($address, ['task' => $task->id]);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.total', 1));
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

    public function test_the_phases_count_only_the_tasks_that_are_still_there_as_they_are_now(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $finished = $this->task();
        $deleted = $this->task();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $finished->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $deleted->id));

        $tasks->update($finished->id, UpdateTaskData::from(['status' => TaskStatus::Completed]));
        $tasks->delete($deleted->id);

        $this->forgetWhilePlansWasOff($plan->id, $phase->id, $finished->id, $deleted->id);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('phases.phases.0.done', 1)
            ->where('phases.phases.0.total', 1)
            ->where('phases.phases.0.isFinished', true)
            ->where('phases.phases.0.isCurrent', false)
            ->has('phases.phases.0.tasks', 1));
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

    /**
     * Puts back what Plans kept of the two tasks before they changed, as when Plans was off while they did.
     */
    #[WritesRows('what Plans keeps of tasks that changed while it was off, which no command makes')]
    private function forgetWhilePlansWasOff(string $planId, string $phaseId, string $finishedId, string $deletedId): void
    {
        DB::table('plan_phase_tasks')->where('task_id', $finishedId)->update(['is_ended' => false]);
        DB::table('plan_phase_tasks')->insert([
            'id' => (string) Str::ulid(),
            'plan_id' => $planId,
            'phase_id' => $phaseId,
            'task_id' => $deletedId,
            'position' => 2,
            'is_ended' => false,
        ]);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, CreatePhaseData::from([
            'title' => 'Build',
            'goal' => 'It runs.',
        ]));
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
