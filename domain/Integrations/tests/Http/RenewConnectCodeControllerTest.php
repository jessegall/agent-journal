<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Http\Controllers\RenewConnectCodeController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RenewConnectCodeController::class)]
final class RenewConnectCodeControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_owner_renews_the_code(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());

        $this->post(ReaderActionAddress::of(RenewConnectCodeCommand::class, $account->id))->assertRedirect();

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);
    }

    public function test_nobody_else_may(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->newActor());

        $this->actor();
        $this->withExceptionHandling();
        $this->post(ReaderActionAddress::of(RenewConnectCodeCommand::class, $account->id))->assertNotFound();

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);
    }
}
