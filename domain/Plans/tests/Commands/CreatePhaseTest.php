<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PhaseCreated;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

#[CommandTest(CreatePhaseCommand::class)]
final class CreatePhaseTest extends EngineTestCase
{
    public function test_phases_line_up_at_the_plan_s_end(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->actorId();

        $this->recordEvents();

        $first = $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new('Build', 'It runs.')));

        $second = $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new('Ship', 'It is out.')));

        $this->assertSame([1, 2], [$first->position, $second->position]);
        $this->assertRaised(PhaseCreated::class);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
