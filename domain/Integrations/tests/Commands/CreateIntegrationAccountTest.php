<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

    public function test_an_actor_holds_one_account_with_a_service_that_is_not_github(): void
    {
        $this->offerLinearToo();

        $this->actor();

        $command = new CreateIntegrationAccountCommand(CreateIntegrationAccountData::new('linear'));

        $this->dispatch($command);

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
        $this->assertDatabaseCount('integration_accounts', 1);
    }

    public function test_an_actor_holds_several_github_accounts_told_apart_by_their_names(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $first = $this->connectedAccount($actor);
        $second = $this->namedAccount($actor, 'Build checker', 'a-second-fake-token');

        $titles = IntegrationAccount::query()->connectedToGithub($actor)->get()->keyBy('id')->map(
            static fn (IntegrationAccount $account): string => $account->shortName(),
        );

        $this->assertSame(self::FAKE_LOGIN, $titles[$first->id]);
        $this->assertSame('Build checker', $titles[$second->id]);
    }

    public function test_an_account_from_before_managers_is_owned_by_its_receiver(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->addOwnerColumnAgain();

        $this->assertDatabaseHas('integration_accounts', [
            'id' => $account->id,
            'owner_actor_id' => $account->actorId,
        ]);

        IntegrationAccount::query()->delete();

        $this->addOwnerColumnAgain();

        $this->assertTrue(Schema::hasColumn('integration_accounts', 'owner_actor_id'));
    }

    /**
     * Takes the owner off every account and runs the migration that gives them one.
     */
    private function addOwnerColumnAgain(): void
    {
        Schema::dropColumns('integration_accounts', 'owner_actor_id');

        $migration = require base_path('domain/Integrations/database/migrations/2026_12_31_190000_add_owner_to_integration_accounts_table.php');

        $migration->up();
    }
}
