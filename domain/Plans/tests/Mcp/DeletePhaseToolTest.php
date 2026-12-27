<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletePhaseTool::class)]
final class DeletePhaseToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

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
}
