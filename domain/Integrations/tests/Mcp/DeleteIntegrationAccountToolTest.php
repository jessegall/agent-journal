<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[ToolTest(DeleteIntegrationAccountTool::class)]
final class DeleteIntegrationAccountToolTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_account_goes(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());

        JournalServer::tool(DeleteIntegrationAccountTool::class, ['account' => $account->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('integration_accounts', ['id' => $account->id]);
    }
}
