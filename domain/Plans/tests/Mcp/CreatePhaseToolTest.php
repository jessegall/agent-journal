<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\PlansStore;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;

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
