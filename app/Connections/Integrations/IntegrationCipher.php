<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationSecretRefused;
use Illuminate\Container\Attributes\Config;
use SensitiveParameter;
use SodiumException;

/**
 * Seals integration credentials with authenticated encryption under the deployment's versioned key, kept outside the
 * secrets volume and its backups. The ciphertext is bound to its reference, registration and generation, so a sealed
 * file moved to another reference, application or generation does not open.
 */
final readonly class IntegrationCipher
{
    private const string FORMAT = 'v1';

    public function __construct(
        #[SensitiveParameter]
        #[Config('journal.integrations.secrets_key')]
        private string $key,
        #[Config('journal.integrations.secrets_key_version')]
        private string $keyVersion,
    ) {}

    public function seal(
        string $reference,
        string $registration,
        int $generation,
        #[SensitiveParameter]
        string $plaintext,
    ): string {
        $uniqueValue = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);

        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            $plaintext,
            $this->binding($reference, $registration, $generation),
            $uniqueValue,
            $this->keyBytes(),
        );

        return implode(':', [self::FORMAT, $this->keyVersion, base64_encode($uniqueValue), base64_encode($sealed)]);
    }

    public function open(string $reference, string $registration, int $generation, string $sealed): string
    {
        $parts = explode(':', $sealed);

        if (count($parts) !== 4 || $parts[0] !== self::FORMAT || $parts[1] !== $this->keyVersion) {
            throw IntegrationSecretRefused::unopenable();
        }

        try {
            $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
                (string) base64_decode($parts[3], true),
                $this->binding($reference, $registration, $generation),
                (string) base64_decode($parts[2], true),
                $this->keyBytes(),
            );
        } catch (SodiumException $refused) {
            throw IntegrationSecretRefused::unopenable($refused);
        }

        if ($plaintext === false) {
            throw IntegrationSecretRefused::unopenable();
        }

        return $plaintext;
    }

    private function binding(string $reference, string $registration, int $generation): string
    {
        return implode("\n", [self::FORMAT, $reference, $registration, (string) $generation]);
    }

    private function keyBytes(): string
    {
        $key = base64_decode($this->key, true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
            throw IntegrationSecretRefused::noKey();
        }

        return $key;
    }
}
