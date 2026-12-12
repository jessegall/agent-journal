<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Domain\Plans\PlansStore;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;
use Inertia\Testing\AssertableInertia;

#[Tests(PlansIndexPage::class)]
final class PlansIndexPageTest extends EngineTestCase
{
    public function test_the_plans_show_newest_number_first(): void
    {
        $this->plan();
        $newest = $this->plan();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plans/Index')
            ->where('frame.title', 'Plans')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_a_plan_item_shows_how_many_of_its_tasks_are_done(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $plans = $this->domain(PlansStore::class);
        $done = $this->task();
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $done->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $this->task()->id));
        $finished = UpdateTaskData::from(['status' => TaskStatus::Completed, 'outcome' => 'Fixed.']);
        $this->domain(TasksStore::class)->update($done->id, $finished);

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', "Plan {$plan->number} · Ship it")
            ->where('results.items.0.line', '1 of 2 tasks done'));
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansStore::class)->create(CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansStore::class)->createPhase($plan->id, CreatePhaseData::from([
            'title' => 'Build',
            'goal' => 'It runs.',
        ]));
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksStore::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
