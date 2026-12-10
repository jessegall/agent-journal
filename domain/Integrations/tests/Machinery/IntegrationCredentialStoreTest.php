<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialKeyMissing;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsMachinery(IntegrationCredentialStore::class)]
final class IntegrationCredentialStoreTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TOKEN = 'gho_sealedtoken';

    public function test_a_sealed_token_opens_for_its_owner_and_its_file_never_holds_it_plainly(): void
    {
        $owner = $this->journal->owner()->actorCalled('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $reference = $store->seal($owner, IntegrationProvider::Github, self::TOKEN);

        $this->assertSame(self::TOKEN, $store->open($reference, $owner, IntegrationProvider::Github));
        $file = $this->journal->service(FileService::class)->read(FilePath::in(RootFolder::IntegrationCredentials, $reference));
        $this->assertStringNotContainsString(self::TOKEN, $file);
    }

    public function test_a_credential_sealed_with_the_application_key_is_sealed_again_with_the_credentials_key(): void
    {
        $owner = $this->journal->owner()->actorCalled('Owner');
        $applicationKeyReference = $this->sealWithApplicationKey($owner);
        $credential = new VerifiedCredential('4242424', 'octo-owner', CredentialSource::PastedToken, $applicationKeyReference);
        $this->journal->runAs('Owner', new ConnectGithubAccountCommand($credential));

        $this->resealMigration()->up();

        $account = $this->journal->fixtures(IntegrationFixtureBuilder::class)->githubAccountOf('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $this->assertNotSame($applicationKeyReference, $account->credential_ref);
        $this->assertSame(self::TOKEN, $store->open($account->credential_ref, $owner, IntegrationProvider::Github));
        $applicationKeyFile = FilePath::in(RootFolder::IntegrationCredentials, $applicationKeyReference);
        $this->assertFalse($this->journal->service(FileService::class)->exists($applicationKeyFile));
    }

    public function test_without_a_credentials_key_nothing_is_sealed(): void
    {
        config()->set('journal.integrations.credentials_key', null);
        $owner = $this->journal->owner()->actorCalled('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $this->assertThrows(fn () => $store->seal($owner, IntegrationProvider::Github, self::TOKEN), CredentialKeyMissing::class);
    }

    public function test_a_sealed_token_does_not_open_for_another_owner_and_is_gone_once_erased(): void
    {
        $journal = $this->journal->user('Colleague')->owner();
        $owner = $journal->actorCalled('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $reference = $store->seal($owner, IntegrationProvider::Github, self::TOKEN);
        $colleague = $journal->actorCalled('Colleague');

        $this->assertThrows(fn () => $store->open($reference, $colleague, IntegrationProvider::Github), CredentialUnreadable::class);

        $store->erase($reference);
        $this->assertThrows(fn () => $store->open($reference, $owner, IntegrationProvider::Github), CredentialUnreadable::class);
    }

    /**
     * A credential sealed the way the journal sealed it before it had a credentials key: with a key drawn from APP_KEY.
     */
    private function sealWithApplicationKey(ActorReference $owner): string
    {
        $reference = 'k1-'.Str::lower((string) Str::ulid());
        $applicationKey = base64_decode(Str::after((string) config('app.key'), 'base64:'), true);
        $key = hash_hkdf('sha256', (string) $applicationKey, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, 'journal integration credentials');
        $randomPrefix = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $boundTo = "{$reference}|{$owner->text()}|github";
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(self::TOKEN, $boundTo, $randomPrefix, $key);
        $file = FilePath::in(RootFolder::IntegrationCredentials, $reference);
        $this->journal->service(FileService::class)->create($file, $randomPrefix.$sealed, Permission::OwnerOnly);

        return $reference;
    }

    private function resealMigration(): Migration
    {
        return require base_path('domain/Integrations/database/migrations/2026_12_05_160000_reseal_credentials_with_their_own_key.php');
    }
}
