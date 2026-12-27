<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Events\PhaseDeleted;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletePhaseCommand::class)]
final class DeletePhaseTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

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
}
