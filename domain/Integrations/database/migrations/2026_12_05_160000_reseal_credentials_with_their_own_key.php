<?php

declare(strict_types=1);

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Credentials sealed with a key drawn from APP_KEY are sealed again with the credentials key, one account at a time,
 * so an interrupted run goes on where it stopped; a credential that no longer opens is left for its owner to connect
 * again. Each old file is erased once its account names the new one.
 */
return new class extends Migration
{
    private const string APPLICATION_KEY_PREFIX = 'k1-';

    private const string APPLICATION_KEY_PURPOSE = 'journal integration credentials';

    public function up(): void
    {
        $accounts = DB::table('integration_accounts')
            ->where('credential_ref', 'like', self::APPLICATION_KEY_PREFIX.'%')
            ->get(['id', 'actor_type', 'actor_id', 'provider', 'credential_ref']);

        foreach ($accounts as $account) {
            $this->reseal($account);
        }
    }

    public function down(): void {}

    private function reseal(stdClass $account): void
    {
        $owner = ActorReference::fromStored($account->actor_type, $account->actor_id);
        $provider = IntegrationProvider::from($account->provider);
        $credential = $this->credentialUnderApplicationKey($account->credential_ref, $owner, $provider);

        if ($credential === null) {
            return;
        }

        $store = app(IntegrationCredentialStore::class);
        $reference = $store->seal($owner, $provider, $credential);

        DB::table('integration_accounts')->where('id', $account->id)->update(['credential_ref' => $reference]);
        $store->erase($account->credential_ref);
    }

    /**
     * The credential under its old key, or null when its file is gone or no longer opens.
     */
    private function credentialUnderApplicationKey(
        string $reference,
        ActorReference $owner,
        IntegrationProvider $provider,
    ): string|null {
        $files = app(FileService::class);
        $file = FilePath::in(RootFolder::IntegrationCredentials, $reference);

        if (! $files->exists($file)) {
            return null;
        }

        $bytes = $files->read($file);
        $prefixLength = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        $randomPrefix = substr($bytes, 0, $prefixLength);
        $sealed = substr($bytes, $prefixLength);
        $boundTo = "{$reference}|{$owner->text()}|{$provider->value}";
        $key = $this->keyFromApplicationKey();
        $credential = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($sealed, $boundTo, $randomPrefix, $key);

        if ($credential === false) {
            return null;
        }

        return $credential;
    }

    private function keyFromApplicationKey(): string
    {
        $applicationKey = (string) config('app.key');
        $encoded = Str::after($applicationKey, 'base64:');
        $keyBytes = (string) base64_decode($encoded, true);
        $keySize = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES;

        return hash_hkdf('sha256', $keyBytes, $keySize, self::APPLICATION_KEY_PURPOSE);
    }
};
