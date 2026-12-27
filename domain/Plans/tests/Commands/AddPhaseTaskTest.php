<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Events\PhaseTaskAdded;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddPhaseTaskCommand::class)]
final class AddPhaseTaskTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_tasks_line_up_in_their_phase_once_per_plan(): void
    {
        $plan = $this->plan();
        $build = $this->phaseOf($plan);
        $ship = $this->phaseOf($plan);
        $first = $this->task();
        $actor = $this->actor()->actorId();

        $this->recordEvents();

        $one = $this->dispatch(new AddPhaseTaskCommand($plan->id, $build->id, $first->id));
        $two = $this->dispatch(new AddPhaseTaskCommand($plan->id, $build->id, $this->task()->id));
        $again = new AddPhaseTaskCommand($plan->id, $ship->id, $first->id);

        $this->assertSame([1, 2], [$one->position, $two->position]);
        $this->assertRaised(PhaseTaskAdded::class);
        $this->assertThrows(fn () => $this->dispatch($again), PlanRefused::class);
    }
}
