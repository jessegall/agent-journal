<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[CommandTest(CreateIntegrationAccountCommand::class)]
final class CreateIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_account_waits_for_its_token_behind_a_code(): void
    {
        $this->recordEvents();

        $actor = $this->actor();

        $data = CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB);

        $account = $this->dispatch(new CreateIntegrationAccountCommand($data));

        $this->assertSame(IntegrationAccountStatus::Waiting, $account->status);
        $this->assertTrue(IntegrationAccount::query()->findOrFail($account->id)->connect_command->isDefined());

        $this->assertDatabaseHas('integration_accounts', [
            'id' => $account->id,
            'actor_id' => $actor->actorId(),
        ]);

        $this->assertRaised(
            IntegrationAccountCreated::class,
            fn (IntegrationAccountCreated $event) => $event->accountId === $account->id,
        );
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

        $command = new CreateIntegrationAccountCommand(
            CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB),
        );

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
        $this->assertDatabaseCount('integration_accounts', 1);
    }
}
