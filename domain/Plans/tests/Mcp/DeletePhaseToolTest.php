<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(DeletePhaseTool::class)]
final class DeletePhaseToolTest extends EngineTestCase
{
    public function test_the_phase_goes(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        JournalServer::tool(DeletePhaseTool::class, [
            'plan' => $plan->id,
            'phase' => $phase->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseMissing('plan_phases', ['id' => $phase->id]);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(title: 'Ship it', brief: new Some('Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, title: 'Build', goal: 'It runs.');
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some('It drops.'));
    }
}
