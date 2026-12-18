<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(DeletePlanTool::class)]
final class DeletePlanToolTest extends EngineTestCase
{
    public function test_the_plan_goes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(DeletePlanTool::class, ['plan' => $plan->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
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
