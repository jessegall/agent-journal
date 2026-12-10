<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Mcp\Tools\CreatePlanTool;

#[Tests(CreatePlanTool::class)]
final class CreatePlanToolTest extends EngineTestCase
{
    public function test_a_plan_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreatePlanTool::class, ['title' => 'Ship it', 'brief' => 'Release 6.'])->assertHasNoErrors();

        $this->assertDatabaseHas('plans', ['title' => 'Ship it', 'status' => 'draft']);
    }
}
