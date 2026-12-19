<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Events\ConnectCodeRenewed;
use Domain\Integrations\Models\IntegrationAccount;

#[CommandTest(RenewConnectCodeCommand::class)]
final class RenewConnectCodeTest extends EngineTestCase
{
    public function test_a_code_that_ran_out_is_replaced_by_one_that_works(): void
    {
        $account = $this->waitingAccount();
        $command = $account->connect_command->get();

        $this->travel(11)->minutes();

        $this->assertTrue($account->fresh()->connect_command->isEmpty());

        $this->recordEvents();

        $this->dispatch(new RenewConnectCodeCommand($account->id));

        $this->assertNotSame($command, $account->fresh()->connect_command->get());
        $this->assertRaised(ConnectCodeRenewed::class);
    }

    public function test_a_code_that_still_works_stays(): void
    {
        $account = $this->waitingAccount();

        $this->recordEvents();

        $this->dispatch(new RenewConnectCodeCommand($account->id));

        $this->assertSame($account->connect_command->get(), $account->fresh()->connect_command->get());
        $this->assertNotRaised(ConnectCodeRenewed::class);
    }

    /**
     * A GitHub account of the signed-in user that waits for its command.
     */
    private function waitingAccount(): IntegrationAccount
    {
        $this->actor();

        $data = CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB);
        $created = $this->dispatch(new CreateIntegrationAccountCommand($data));

        return IntegrationAccount::query()->findOrFail($created->id);
    }
}
