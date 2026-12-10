<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PhaseTaskAdded;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(AddPhaseTaskCommand::class)]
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

        $one = $this->dispatch(new AddPhaseTaskCommand($actor, $plan->id, $build->id, $first->id));
        $two = $this->dispatch(new AddPhaseTaskCommand($actor, $plan->id, $build->id, $this->task()->id));
        $again = new AddPhaseTaskCommand($actor, $plan->id, $ship->id, $first->id);

        $this->assertSame([1, 2], [$one->position, $two->position]);
        $this->assertRaised(PhaseTaskAdded::class);
        $this->assertThrows(fn () => $this->dispatch($again), PlanRefused::class);
    }

    private function plan(): PlanResource
    {
        return $this->domain(PlansDomain::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansDomain::class)->createPhase($this->actor(), $plan->id, new CreatePhaseData('Build', 'It runs.'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
