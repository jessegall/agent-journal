<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(UpdatePlanTool::class)]
final class UpdatePlanToolTest extends EngineTestCase
{
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_the_status_changes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(UpdatePlanTool::class, ['plan' => $plan->id, 'status' => 'started'])->assertHasNoErrors();

        $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => 'started', 'title' => self::SAMPLE_SHIP_IT]);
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
