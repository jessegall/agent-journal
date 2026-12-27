<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletePlanTool::class)]
final class DeletePlanToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_the_plan_goes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(DeletePlanTool::class, ['plan' => $plan->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }
}
