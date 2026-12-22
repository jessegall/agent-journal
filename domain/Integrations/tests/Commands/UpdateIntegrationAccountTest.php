<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateIntegrationAccountCommand::class)]
final class UpdateIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The migration that approves the reads of the accounts connected from the command line.
     */
    private const string MIGRATION = 'domain/Integrations/database/migrations/2027_01_03_110000_approve_the_reads_of_connected_accounts.php';

    public function test_the_token_is_sealed_and_the_account_connected(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $this->recordEvents();

        $data = UpdateIntegrationAccountData::new($this->codeOf($waiting->id), 'fake-token-for-tests');

        $account = $this->dispatch(new UpdateIntegrationAccountCommand($waiting->id, $data));

        $this->assertSame(IntegrationAccountStatus::Connected, $account->status);
        $this->assertSame(self::FAKE_LOGIN, $account->login->get());
        $this->assertSame(1, $secrets->count());

        $this->assertDatabaseMissing('integration_accounts', [
            'id' => $account->id,
            'secret_reference' => null,
        ]);

        $this->assertDatabaseHas('integration_accounts', [
            'id' => $account->id,
            'code_digest' => null,
        ]);

        $this->assertRaised(IntegrationAccountUpdated::class);
    }

    public function test_an_account_connected_from_the_command_line_has_its_reads_approved(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $connected = $this->connectedAccount($this->actor());
        $account = IntegrationAccount::query()->findOrFail($connected->id);

        $this->assertSame(IntegrationReadiness::Ready, $account->readiness());
    }

    public function test_an_account_connected_before_its_reads_counted_as_approved_becomes_ready(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $connected = $this->accountAwaitingApproval($this->actor());
        $waiting = $this->waitingAccount($this->newActor());

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $account = IntegrationAccount::query()->findOrFail($connected->id);
        $untouched = IntegrationAccount::query()->findOrFail($waiting->id);

        $this->assertSame(IntegrationReadiness::Ready, $account->readiness());
        $this->assertTrue($untouched->reads_hash->isEmpty());
    }

    public function test_a_wrong_code_seals_nothing(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $command = new UpdateIntegrationAccountCommand(
            $waiting->id,
            UpdateIntegrationAccountData::new('wrong', 'fake-token-for-tests'),
        );

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
        $this->assertSame(0, $secrets->count());
        Http::assertNothingSent();
    }

    public function test_a_spent_code_is_refused(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $command = new UpdateIntegrationAccountCommand(
            $account->id,
            UpdateIntegrationAccountData::new(str_repeat('a', 64), 'fake-token-for-tests'),
        );

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }

    public function test_a_token_github_does_not_accept_is_refused_and_not_sealed(): void
    {
        $secrets = $this->fakeSecrets();

        Http::fake(['api.github.com/user' => Http::response(['message' => 'Bad credentials'], 401)]);

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $data = UpdateIntegrationAccountData::new($this->codeOf($waiting->id), 'fake-token-for-tests');

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateIntegrationAccountCommand($waiting->id, $data)),
            IntegrationAccountRefused::class,
        );

        $this->assertSame(0, $secrets->count());
    }

    public function test_a_code_past_its_time_is_refused(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);
        $code = $this->codeOf($waiting->id);

        $this->travel(11)->minutes();

        $command = new UpdateIntegrationAccountCommand(
            $waiting->id,
            UpdateIntegrationAccountData::new($code, 'fake-token-for-tests'),
        );

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }
}
