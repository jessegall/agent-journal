<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;

#[CommandTest(UpdateIntegrationAccountCommand::class)]
final class UpdateIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_token_is_sealed_and_the_account_connected(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $this->recordEvents();

        $data = UpdateIntegrationAccountData::from([
            'code' => $this->codeOf($waiting->id),
            'token' => 'fake-token-for-tests',
        ]);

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

    public function test_a_wrong_code_seals_nothing(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $command = new UpdateIntegrationAccountCommand($waiting->id, UpdateIntegrationAccountData::from([
            'code' => 'wrong',
            'token' => 'fake-token-for-tests',
        ]));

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

        $command = new UpdateIntegrationAccountCommand($account->id, UpdateIntegrationAccountData::from([
            'code' => str_repeat('a', 64),
            'token' => 'fake-token-for-tests',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }

    public function test_a_token_github_does_not_accept_is_refused_and_not_sealed(): void
    {
        $secrets = $this->fakeSecrets();

        Http::fake(['api.github.com/user' => Http::response(['message' => 'Bad credentials'], 401)]);

        $actor = $this->actor();
        $waiting = $this->waitingAccount($actor);

        $data = UpdateIntegrationAccountData::from([
            'code' => $this->codeOf($waiting->id),
            'token' => 'fake-token-for-tests',
        ]);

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

        $command = new UpdateIntegrationAccountCommand($waiting->id, UpdateIntegrationAccountData::from([
            'code' => $code,
            'token' => 'fake-token-for-tests',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }
}
