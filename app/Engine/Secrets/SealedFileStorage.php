<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Attributes\ConfigOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * The store the credentials container runs: each secret in a file of its own, sealed with the container's key and
 * bound to its reference and owner, so a file moved to another owner does not open.
 */
final readonly class SealedFileStorage implements SecretStorage
{
    /**
     * The key id.
     */
    private const string KEY_ID = 'k2';

    /**
     * The file mode.
     */
    private const int FILE_MODE = 0600;

    /**
     * The file mode a sealed secret has, as the filesystem reports it.
     */
    private const string FILE_MODE_TEXT = '0600';

    /**
     * @param  Filesystem  $files
     * @param  string  $folder
     * @param  Option<string>  $key
     */
    public function __construct(
        private Filesystem $files,
        #[Config('journal.secrets.folder')]
        private string $folder,
        #[SensitiveParameter]
        #[ConfigOption('journal.secrets.key')]
        private Option $key = new None(),
    ) {}

    /**
     * Seals the secret into a new file and gives back the reference that names it.
     *
     * @param  string  $secret
     * @param  string  $owner
     * @return string
     *
     * @throws SecretKeyMissing
     */
    #[Override]
    public function seal(#[SensitiveParameter] string $secret, string $owner): string
    {
        $reference = self::KEY_ID.'-'.Str::lower((string) Str::ulid());
        $bytes = $this->sealedBytesOf($secret, $reference, $owner);

        $this->write($reference, $bytes);

        return $reference;
    }

    /**
     * The secret the reference names, opened for the owner.
     *
     * @param  string  $reference
     * @param  string  $owner
     * @return string
     *
     * @throws SecretUnreadable
     * @throws SecretKeyMissing
     */
    #[Override]
    public function open(string $reference, string $owner): string
    {
        $path = $this->pathOf($reference);

        if (! $this->files->exists($path)) {
            throw SecretUnreadable::refused();
        }

        $bytes = $this->files->get($path);

        return $this->openedSecretOf($bytes, $reference, $owner);
    }

    /**
     * The random bytes the seal starts from, then the secret sealed to the reference and its owner.
     */
    private function sealedBytesOf(#[SensitiveParameter] string $secret, string $reference, string $owner): string
    {
        $token = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $boundTo = self::boundTo($reference, $owner);
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($secret, $boundTo, $token, $this->keyBytes());

        return $token.$sealed;
    }

    /**
     * Writes the sealed bytes to the reference's file, readable by this service alone; a file that was not written whole
     * or not made private is removed, and the seal refused.
     */
    private function write(string $reference, string $bytes): void
    {
        $path = $this->pathOf($reference);

        $this->files->ensureDirectoryExists($this->folder, 0700);

        $written = $this->files->put($path, $bytes);
        $isWhole = $written === strlen($bytes);

        if (! $this->isPrivate($isWhole, $path) || $this->files->chmod($path) !== self::FILE_MODE_TEXT) {
            $this->files->delete($path);

            throw SecretServiceUnreachable::failedWith('seal', 500);
        }
    }

    /**
     * Whether the file is whole and now readable by its owner alone.
     */
    private function isPrivate(bool $isWhole, string $path): bool
    {
        return $isWhole && $this->files->chmod($path, self::FILE_MODE);
    }

    /**
     * The secret the bytes hold, refused when they were not sealed to the reference and its owner with this key.
     */
    private function openedSecretOf(string $bytes, string $reference, string $owner): string
    {
        $token = substr($bytes, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $sealed = substr($bytes, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $boundTo = self::boundTo($reference, $owner);
        $secret = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($sealed, $boundTo, $token, $this->keyBytes());

        if ($secret === false) {
            throw SecretUnreadable::refused();
        }

        return $secret;
    }

    /**
     * Deletes the secret's file; a reference already gone is fine, a file that stays is refused.
     */
    #[Override]
    public function erase(string $reference): void
    {
        $path = $this->pathOf($reference);

        if ($this->isLeft($path)) {
            throw SecretServiceUnreachable::failedWith('erase', 500);
        }
    }

    /**
     * Whether the file is still there after an attempt to delete it.
     */
    private function isLeft(string $path): bool
    {
        return $this->files->exists($path) && ! $this->files->delete($path);
    }

    /**
     * The file that holds the reference's secret.
     */
    private function pathOf(string $reference): string
    {
        return "{$this->folder}/{$reference}";
    }

    /**
     * What a sealed secret is bound to besides the key: its own reference and its owner.
     */
    private static function boundTo(string $reference, string $owner): string
    {
        return "{$reference}|{$owner}";
    }

    /**
     * The key's bytes, refused when the installer wrote none or one of the wrong size.
     *
     * @return string
     *
     * @throws SecretKeyMissing
     */
    private function keyBytes(): string
    {
        $bytes = base64_decode($this->key->getOrThrow(SecretKeyMissing::forSetting('journal.secrets.key')), true);

        if ($this->isWrongKeyLength($bytes)) {
            throw SecretKeyMissing::forSetting('journal.secrets.key');
        }

        return $bytes;
    }

    /**
     * Whether the decoded key is missing or has the wrong number of bytes.
     *
     * @param  string|false  $bytes
     *
     * @phpstan-assert-if-false !=false $bytes
     *
     * @return bool
     */
    private function isWrongKeyLength(string|false $bytes): bool
    {
        return $bytes === false || strlen($bytes) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES;
    }
}
