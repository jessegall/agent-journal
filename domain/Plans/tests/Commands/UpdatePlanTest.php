<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(UpdatePlanCommand::class)]
final class UpdatePlanTest extends EngineTestCase
{
    public function test_an_ended_plan_stays_ended(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->getKey();
        $this->recordEvents();

        $done = $this->dispatch(new UpdatePlanCommand($actor, $plan->id, new UpdatePlanData(status: PlanStatus::Completed)));
        $restart = new UpdatePlanCommand($actor, $plan->id, new UpdatePlanData(status: PlanStatus::Started));

        $this->assertSame(['Ship it', PlanStatus::Completed], [$done->title, $done->status]);
        $this->assertRaised(PlanUpdated::class);
        $this->assertThrows(fn () => $this->dispatch($restart), PlanRefused::class);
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
