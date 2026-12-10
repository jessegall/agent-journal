<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\PlansStore;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;
use Inertia\Testing\AssertableInertia;

#[Tests(PlanShowPage::class)]
final class PlanShowPageTest extends EngineTestCase
{
    public function test_the_plan_shows_with_its_phases_and_their_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $this->domain(PlansStore::class)->addPhaseTask($this->actor(), $plan->id, $phase->id, $task->id);

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plans/Index')
            ->where('selectedKey', $plan->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.subtitle', 'Ship it')
            ->where('reader.body', 'Release 6.')
            ->has('reader.sections.0.lines', 1)
            ->where('reader.sections.0.lines.0.text', 'Build'));
    }

    private function plan(): PlanResource
    {
        return $this->domain(PlansStore::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansStore::class)->createPhase($this->actor(), $plan->id, new CreatePhaseData('Build', 'It runs.'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksStore::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
