<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

#[CommandTest(UpdatePlanCommand::class)]
final class UpdatePlanTest extends EngineTestCase
{
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_an_ended_plan_stays_ended(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->actorId();

        $this->recordEvents();

        $done = $this->dispatch(
            new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Completed)),
        );

        $restart = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Started));

        $this->assertSame([self::SAMPLE_SHIP_IT, PlanStatus::Completed], [$done->title, $done->status]);
        $this->assertRaised(PlanCompleted::class);
        $this->assertThrows(fn () => $this->dispatch($restart), PlanRefused::class);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(
            new CreatePlanCommand(CreatePlanData::new(title: self::SAMPLE_SHIP_IT, brief: 'Release 6.')),
        );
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
