<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PhaseTaskAdded;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(AddPhaseTaskCommand::class)]
final class AddPhaseTaskTest extends EngineTestCase
{
    public function test_tasks_line_up_in_their_phase_once_per_plan(): void
    {
        $plan = $this->plan();
        $build = $this->phaseOf($plan);
        $ship = $this->phaseOf($plan);
        $first = $this->task();
        $actor = $this->actor()->getKey();

        $this->recordEvents();

        $one = $this->dispatch(new AddPhaseTaskCommand($plan->id, $build->id, $first->id));
        $two = $this->dispatch(new AddPhaseTaskCommand($plan->id, $build->id, $this->task()->id));
        $again = new AddPhaseTaskCommand($plan->id, $ship->id, $first->id);

        $this->assertSame([1, 2], [$one->position, $two->position]);
        $this->assertRaised(PhaseTaskAdded::class);
        $this->assertThrows(fn () => $this->dispatch($again), PlanRefused::class);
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
