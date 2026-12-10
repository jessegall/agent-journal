<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(CreatePhaseTool::class)]
final class CreatePhaseToolTest extends EngineTestCase
{
    public function test_a_phase_is_created(): void
    {
        $plan = $this->plan();

        JournalServer::tool(CreatePhaseTool::class, ['plan' => $plan->id, 'title' => 'Build', 'goal' => 'It runs.'])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('plan_phases', ['plan_id' => $plan->id, 'title' => 'Build', 'position' => 1]);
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
