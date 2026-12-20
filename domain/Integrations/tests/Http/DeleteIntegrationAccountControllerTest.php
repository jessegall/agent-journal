<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DeleteIntegrationAccountController::class)]
final class DeleteIntegrationAccountControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_owner_disconnects_the_account(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());

        $this->post(ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $account->id))->assertRedirect();

        $this->assertDatabaseMissing('integration_accounts', ['id' => $account->id]);
    }

    public function test_nobody_else_may(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->newActor());

        $this->actor();
        $this->withExceptionHandling();
        $this->post(ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $account->id))->assertNotFound();

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);
    }
}
