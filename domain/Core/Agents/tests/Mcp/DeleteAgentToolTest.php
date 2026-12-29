<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentTool::class)]
final class DeleteAgentToolTest extends EngineTestCase
{
    use SeedsAccounts;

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

    public function test_someone_other_than_the_owner_cannot_delete_the_agent(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $accountId = $this->accountId();
        $making = new CreateAgentCommand($accountId, $data);

        $this->dispatch(new ShareAccountCommand($accountId, true));

        $agent = $this->asActor($this->newActor(), fn (): AgentResource => $this->dispatch($making));

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(DeleteAgentTool::class, ['agent' => $agent->id])
            ->assertHasErrors());

        $this->assertDatabaseHas('agents', ['id' => $agent->id]);

        JournalServer::tool(DeleteAgentTool::class, ['agent' => $agent->id])->assertHasNoErrors();
    }
}
