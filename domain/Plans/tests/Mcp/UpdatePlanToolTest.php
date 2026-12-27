<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdatePlanTool::class)]
final class UpdatePlanToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    private const string TITLE = 'Ship it';

    public function test_the_status_changes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(UpdatePlanTool::class, [
            'plan' => $plan->id,
            'status' => 'awaiting',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'awaiting',
            'title' => self::TITLE,
        ]);
    }
}
