<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use PhpOption\None;

#[Tests(CreateIntegrationAccountCommand::class)]
final class CreateIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_account_waits_for_its_token_behind_a_code(): void
    {
        $this->recordEvents();
        $actor = $this->actor();
        $data = new CreateIntegrationAccountData(IntegrationProvider::Github, None::create());

        $account = $this->dispatch(new CreateIntegrationAccountCommand($actor->getKey(), $data));

        $this->assertSame(IntegrationAccountStatus::Waiting, $account->status);
        $this->assertTrue($account->connectCommand->isDefined());
        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id, 'actor_id' => $actor->getKey()]);
        $this->assertRaised(IntegrationAccountCreated::class, fn (IntegrationAccountCreated $event) => $event->accountId === $account->id);
    }

    public function test_only_the_digest_of_the_code_is_kept(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $this->assertDatabaseHas('integration_accounts', [
            'id' => $account->id,
            'code_digest' => hash('sha256', $code),
        ]);

        $this->assertDatabaseMissing('integration_accounts', ['code_digest' => $code]);
    }

    public function test_an_actor_holds_one_account_with_a_service(): void
    {
        $actor = $this->actor();
        $this->waitingAccount($actor);
        $command = new CreateIntegrationAccountCommand($actor->getKey(), new CreateIntegrationAccountData(IntegrationProvider::Github, None::create()));

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
        $this->assertDatabaseCount('integration_accounts', 1);
    }
}
