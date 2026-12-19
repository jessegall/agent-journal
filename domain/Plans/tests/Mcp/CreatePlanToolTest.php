<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\CreatePlanTool;

#[ToolTest(CreatePlanTool::class)]
final class CreatePlanToolTest extends EngineTestCase
{
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_a_plan_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreatePlanTool::class, [
            'title' => self::SAMPLE_SHIP_IT,
            'brief' => 'Release 6.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('plans', [
            'title' => self::SAMPLE_SHIP_IT,
            'status' => 'draft',
        ]);
    }
}
