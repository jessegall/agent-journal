<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialKeyMissing;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Keeps connected accounts' credentials sealed on the accounts volume: each in a create-once, owner-only file,
 * encrypted with a key derived from the application key, which lives neither on the volume nor in the database, and
 * bound to its owner and service so a file moved to another account does not open.
 *
 * @deprecated
 */
final readonly class IntegrationCredentialStore
{
    private const string KEY_ID = 'k2';

    public function __construct(
        private FileService $files,
        #[SensitiveParameter]
        #[Config('journal.integrations.credentials_key')]
        private string|null $credentialsKey = null,
    ) {}

    /**
     * Seals the credential for its owner and service, and answers the reference that names it.
     *
     * @throws CredentialKeyMissing
     */
    public function seal(
        ActorReference $owner,
        IntegrationProvider $provider,
        #[SensitiveParameter]
        string $credential,
    ): string {
        $reference = self::KEY_ID.'-'.Str::lower((string) Str::ulid());
        $randomPrefix = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $boundTo = $this->boundTo($reference, $owner, $provider);
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($credential, $boundTo, $randomPrefix, $this->key());

        $this->files->create($this->fileOf($reference), $randomPrefix.$sealed, Permission::OwnerOnly);

        return $reference;
    }

    /**
     * The credential a reference names, opened for its owner and service.
     *
     * @throws CredentialUnreadable
     * @throws CredentialKeyMissing
     */
    public function open(string $reference, ActorReference $owner, IntegrationProvider $provider): string
    {
        $file = $this->fileOf($reference);

        if (! $this->files->exists($file)) {
            throw CredentialUnreadable::at($reference);
        }

        $bytes = $this->files->read($file);

        return $this->decrypt($bytes, $reference, $owner, $provider);
    }

    /**
     * Erases the sealed credential; a reference already gone is fine.
     */
    public function erase(string $reference): void
    {
        $file = $this->fileOf($reference);

        if ($this->files->exists($file)) {
            $this->files->delete($file);
        }
    }

    private function decrypt(
        string $bytes,
        string $reference,
        ActorReference $owner,
        IntegrationProvider $provider,
    ): string {
        $randomPrefix = substr($bytes, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $sealed = substr($bytes, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $boundTo = $this->boundTo($reference, $owner, $provider);
        $key = $this->key();
        $credential = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($sealed, $boundTo, $randomPrefix, $key);

        if ($credential === false) {
            throw CredentialUnreadable::at($reference);
        }

        return $credential;
    }

    private function fileOf(string $reference): FilePath
    {
        return FilePath::in(RootFolder::IntegrationCredentials, $reference);
    }

    /**
     * What a sealed credential is bound to besides its key: its own reference, its owner and its service.
     */
    private function boundTo(string $reference, ActorReference $owner, IntegrationProvider $provider): string
    {
        return "{$reference}|{$owner->text()}|{$provider->value}";
    }

    /**
     * The credentials key's bytes, refused when the installer wrote none or a key of the wrong size.
     *
     * @throws CredentialKeyMissing
     */
    private function key(): string
    {
        $keyBytes = base64_decode((string) $this->credentialsKey, true);

        if ($this->hasInvalidEncryptionKey($keyBytes)) {
            throw new CredentialKeyMissing();
        }

        return $keyBytes;
    }

    /** @phpstan-assert-if-false !=false $bytes */
    private function hasInvalidEncryptionKey(string|false $bytes): bool
    {
        return $bytes === false || strlen($bytes) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES;
    }
}
