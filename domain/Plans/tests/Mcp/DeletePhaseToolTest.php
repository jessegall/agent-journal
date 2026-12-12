<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\PlansStore;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;

#[Tests(DeletePhaseTool::class)]
final class DeletePhaseToolTest extends EngineTestCase
{
    public function test_the_phase_goes(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        JournalServer::tool(DeletePhaseTool::class, ['plan' => $plan->id, 'phase' => $phase->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('plan_phases', ['id' => $phase->id]);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansStore::class)->create(CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansStore::class)->createPhase($plan->id, CreatePhaseData::from([
            'title' => 'Build',
            'goal' => 'It runs.',
        ]));
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksStore::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
