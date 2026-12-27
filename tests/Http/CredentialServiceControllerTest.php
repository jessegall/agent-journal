<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Secrets\CredentialServiceClient;
use App\Engine\Secrets\Http\CredentialServiceController;
use App\Engine\Secrets\SecretsServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CredentialServiceController::class)]
final class CredentialServiceControllerTest extends EngineTestCase
{
    public function test_a_secret_is_sealed_opened_for_its_owner_alone_and_erased(): void
    {
        $folder = storage_path('framework/testing/secrets-'.uniqid());

        config([
            'journal.secrets.folder' => $folder,
            'journal.secrets.serves' => true,
        ]);

        $this->beforeApplicationDestroyed(static fn (): bool => new Filesystem()->deleteDirectory($folder));

        new SecretsServiceProvider($this->app)->boot();

        $sealed = [
            'reference' => $this->postJson('/credentials/seal', [
                'secret' => 'fake-secret-for-tests',
                'owner' => 'actor-one|github',
            ])->assertOk()->json('reference'),
            'owner' => 'actor-one|github',
        ];

        $this->postJson('/credentials/open', $sealed)->assertOk()->assertExactJson(['secret' => 'fake-secret-for-tests']);

        $this->postJson('/credentials/open', [...$sealed, 'owner' => 'actor-two|github'])
            ->assertStatus(422)
            ->assertHeader(CredentialServiceClient::REFUSAL_HEADER, CredentialServiceClient::UNREADABLE);

        $this->postJson('/credentials/erase', $sealed)->assertNoContent();
        $this->postJson('/credentials/open', $sealed)->assertStatus(422);
    }
}
