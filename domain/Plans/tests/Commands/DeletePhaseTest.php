<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Events\PhaseDeleted;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(DeletePhaseCommand::class)]
final class DeletePhaseTest extends EngineTestCase
{
    public function test_the_phase_goes_and_its_tasks_leave_the_plan(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $this->task()->id));
        $this->recordEvents();

        $this->dispatch(new DeletePhaseCommand($plan->id, $phase->id));

        $this->assertDatabaseCount('plan_phases', 0);
        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertRaised(PhaseDeleted::class);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(title: 'Ship it', brief: new Some('Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, title: 'Build', goal: 'It runs.');
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some('It drops.'));
    }
}
