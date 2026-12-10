<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(DeleteIntegrationAccountCommand::class)]
final class DeleteIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_account_goes_and_its_secret_is_erased(): void
    {
        $secrets = $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $this->assertSame(1, $secrets->count());

        $this->dispatch(new DeleteIntegrationAccountCommand($actor->getKey(), $account->id));

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertSame(0, $secrets->count());
    }

    public function test_a_waiting_account_goes_with_no_secret_to_erase(): void
    {
        $secrets = $this->fakeSecrets();
        $actor = $this->actor();
        $account = $this->waitingAccount($actor);
        $this->recordEvents();

        $this->dispatch(new DeleteIntegrationAccountCommand($actor->getKey(), $account->id));

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertRaised(IntegrationAccountDeleted::class, fn (IntegrationAccountDeleted $event) => $event->secretReference->isEmpty());
        $this->assertSame(0, $secrets->count());
    }
}
