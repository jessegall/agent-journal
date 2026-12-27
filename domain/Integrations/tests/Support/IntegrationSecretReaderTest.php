<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\UserAccess;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationSecretReader::class)]
final class IntegrationSecretReaderTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_key_of_a_github_account_goes_to_github_and_to_no_other_server(): void
    {
        $this->fakeSecrets();

        $permit = $this->permit();
        $reader = $this->app->make(IntegrationSecretReader::class);

        $this->assertSame(self::FAKE_TOKEN, $reader->open($permit, 'api.github.com'));
        $this->assertSame(self::FAKE_TOKEN, $reader->open($permit, 'github.com'));

        foreach (['github.com.example', 'api.weather.example', ''] as $host) {
            $this->assertThrows(static fn () => $reader->open($permit, $host), IntegrationAccountRefused::class);
        }
    }

    public function test_a_token_that_cannot_be_read_asks_to_connect_again(): void
    {
        $secrets = $this->fakeSecrets();
        $permit = $this->permit();

        $secrets->erase($permit->reference->get());

        try {
            $this->app->make(IntegrationSecretReader::class)->open($permit, 'github.com');

            $this->fail('The token opened.');
        } catch (IntegrationAccountRefused $refused) {
            $this->assertSame('integration.reconnect', $refused->refusal);
        }
    }

    /**
     * The permit of a user for their own GitHub account.
     */
    private function permit(): KeyPermit
    {
        $this->fakeGithub();

        $user = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);

        return $this->app->make(UserAccess::class)->permitFor($user, $account);
    }
}
