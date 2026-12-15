<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(UpdatePlanCommand::class)]
final class UpdatePlanTest extends EngineTestCase
{
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_an_ended_plan_stays_ended(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->getKey();

        $this->recordEvents();

        $done = $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::from(['status' => PlanStatus::Completed])));
        $restart = new UpdatePlanCommand($plan->id, UpdatePlanData::from(['status' => PlanStatus::Started]));

        $this->assertSame([self::SAMPLE_SHIP_IT, PlanStatus::Completed], [$done->title, $done->status]);
        $this->assertRaised(PlanUpdated::class);
        $this->assertThrows(fn () => $this->dispatch($restart), PlanRefused::class);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => self::SAMPLE_SHIP_IT,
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
