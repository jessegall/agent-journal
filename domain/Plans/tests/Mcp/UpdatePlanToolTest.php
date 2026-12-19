<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(UpdatePlanTool::class)]
final class UpdatePlanToolTest extends EngineTestCase
{
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_the_status_changes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(UpdatePlanTool::class, [
            'plan' => $plan->id,
            'status' => 'started',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'started',
            'title' => self::SAMPLE_SHIP_IT,
        ]);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(title: self::SAMPLE_SHIP_IT, brief: new Some('Release 6.'));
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
