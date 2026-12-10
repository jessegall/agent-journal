<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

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
