<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PhaseCreated;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(CreatePhaseCommand::class)]
final class CreatePhaseTest extends EngineTestCase
{
    public function test_phases_line_up_at_the_plan_s_end(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->getKey();
        $this->recordEvents();

        $first = $this->dispatch(new CreatePhaseCommand($actor, $plan->id, new CreatePhaseData('Build', 'It runs.')));
        $second = $this->dispatch(new CreatePhaseCommand($actor, $plan->id, new CreatePhaseData('Ship', 'It is out.')));

        $this->assertSame([1, 2], [$first->position, $second->position]);
        $this->assertRaised(PhaseCreated::class);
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
