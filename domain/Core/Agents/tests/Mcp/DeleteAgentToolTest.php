<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;

#[ToolTest(DeleteAgentTool::class)]
final class DeleteAgentToolTest extends EngineTestCase
{
    public function test_the_agent_goes(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        JournalServer::tool(DeleteAgentTool::class, ['agent' => $agent->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
    }
}
