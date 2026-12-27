<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Events\ConnectCodeRenewed;
use Domain\Integrations\Models\IntegrationAccount;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewConnectCodeCommand::class)]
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

    public function test_the_owner_renews_it_from_the_page_and_stays_there(): void
    {
        $account = $this->waitingAccount();
        $command = $account->connect_command->get();

        $this->travel(11)->minutes();

        $this->from('/setup/github')
            ->post(ReaderActionAddress::of(RenewConnectCodeCommand::class, $account->id))
            ->assertRedirect('/setup/github')
            ->assertInertiaFlashMissing('notice');

        $this->assertNotSame($command, $account->fresh()->connect_command->get());
    }

    public function test_nobody_else_renews_it(): void
    {
        $account = $this->waitingAccount();
        $stranger = $this->newActor();

        $this->travel(11)->minutes();
        $this->actingAs($stranger);
        $this->current()->actAs($stranger);

        $this->withExceptionHandling();
        $this->post(ReaderActionAddress::of(RenewConnectCodeCommand::class, $account->id))->assertNotFound();

        $this->assertTrue($account->fresh()->connect_command->isEmpty());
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
