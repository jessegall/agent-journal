<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Secrets\Console\CredentialServiceValidator;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\CredentialServiceClient;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

#[EngineTest(CredentialServiceValidator::class)]
final class CredentialServiceValidatorTest extends EngineTestCase
{
    public function test_a_value_that_comes_back_whole_passes_and_is_erased(): void
    {
        $secrets = $this->fakeSecrets();

        $this->artisan('journal:check-credentials')
            ->expectsOutput(__('core.engine.secrets.console.credential_service_validator.works'))
            ->assertSuccessful();

        $this->assertSame(0, $secrets->count());
    }

    public function test_a_value_that_comes_back_changed_fails_and_is_erased(): void
    {
        Http::fake([
            'credentials/seal' => Http::response(['reference' => 'k2-00000000000000000000000001']),
            'credentials/open' => Http::response(['secret' => 'another-value']),
            'credentials/erase' => Http::response(null, 204),
        ]);

        $this->app->bind(SecretStorage::class, CredentialServiceClient::class);

        $this->artisan('journal:check-credentials')
            ->expectsOutput(__('core.engine.secrets.console.credential_service_validator.failed'))
            ->assertFailed();

        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), 'credentials/erase'));
    }

    public function test_an_unreached_service_fails(): void
    {
        Http::fake([
            'credentials/seal' => fn () => throw new ConnectionException('no socket'),
        ]);

        $this->app->bind(SecretStorage::class, CredentialServiceClient::class);

        $this->artisan('journal:check-credentials')
            ->expectsOutput(__('core.engine.secrets.console.credential_service_validator.failed'))
            ->assertFailed();
    }
}
