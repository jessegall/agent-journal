<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteIntegrationAccountTool::class)]
final class DeleteIntegrationAccountToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_the_account_goes(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());

        JournalServer::tool(DeleteIntegrationAccountTool::class, ['account' => $account->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('integration_accounts', ['id' => $account->id]);
    }

    public function test_the_number_a_user_sees_is_no_id(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());

        JournalServer::tool(DeleteIntegrationAccountTool::class, ['account' => '1'])->assertHasErrors();

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);
    }

    public function test_an_account_somebody_else_manages_stays(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->newActor());

        $this->actor();

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(
            DeleteIntegrationAccountTool::class,
            ['account' => $account->id],
        )->assertHasErrors([__('core.policy.unavailable')]));

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);

        JournalServer::tool(DeleteIntegrationAccountTool::class, ['account' => $account->id])->assertHasNoErrors();
    }
}
