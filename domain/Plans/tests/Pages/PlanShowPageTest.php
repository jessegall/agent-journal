<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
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
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plans/Index')
            ->where('selectedKey', $plan->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Plan {$plan->number}")
            ->where('reader.title', 'Ship it')
            ->where('reader.state.label', 'Draft')
            ->where('reader.fields.0.value', '0 of 1 tasks done')
            ->where('reader.body', 'Release 6.')
            ->where('reader.sections.0.title', 'Phase 1 · Build')
            ->where('reader.sections.0.lines.0.text', 'It runs.')
            ->where('reader.sections.0.lines.1.text', "Task {$task->number} · Fix the socket")
            ->where('reader.primaryActions.0.label', 'Start'));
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
