<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreatePhaseTool::class)]
final class CreatePhaseToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_a_phase_is_created(): void
    {
        $plan = $this->plan();

        JournalServer::tool(CreatePhaseTool::class, [
            'plan' => $plan->id,
            'title' => 'Build',
            'goal' => 'It runs.',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('plan_phases', [
            'plan_id' => $plan->id,
            'title' => 'Build',
            'position' => 1,
        ]);
    }
}
