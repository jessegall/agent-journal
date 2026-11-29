<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Data\SealedGrantData;
use App\Connections\Exceptions\IntegrationSecretRefused;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Values\FilePath;
use SensitiveParameter;

/**
 * The sealed credential bundles of integration accounts, each a file named by its server-made reference in the
 * private integration secrets place. A bundle is written once and never changed: a renewal writes a new reference,
 * and a write never replaces a file that is already there.
 */
final readonly class IntegrationSecrets
{
    private const string REFERENCE = '/^[a-z0-9-]+$/';

    public function __construct(private Files $files, private IntegrationCipher $cipher) {}

    /**
     * Seals the bundle under its reserved reference; the file is created whole or not at all.
     */
    public function stage(string $reference, string $registration, int $generation, GrantBundle $grant): void
    {
        $sealed = $this->cipher->seal($reference, $registration, $generation, $grant->toSealedJson());
        $this->files->create($this->path($reference), $sealed, Permissions::OwnerOnly);
    }

    /**
     * Seals one secret value, such as an attempt's PKCE verifier or an application's client secret, bound to what it
     * belongs to.
     */
    public function stageValue(string $reference, string $owner, #[SensitiveParameter] string $value): void
    {
        $sealed = $this->cipher->seal($reference, $owner, 0, $value);
        $this->files->create($this->path($reference), $sealed, Permissions::OwnerOnly);
    }

    public function value(string $reference, string $owner): string
    {
        return $this->cipher->open($reference, $owner, 0, $this->files->read($this->path($reference)));
    }

    public function has(string $reference): bool
    {
        return $this->files->exists($this->path($reference));
    }

    /**
     * The bundle under the reference, opened only for the registration and generation it was sealed for.
     */
    public function read(string $reference, string $registration, int $generation): GrantBundle
    {
        $sealed = $this->files->read($this->path($reference));
        $json = $this->cipher->open($reference, $registration, $generation, $sealed);

        return GrantBundle::fromSealed(SealedGrantData::from(json_decode($json, true, 4, JSON_THROW_ON_ERROR)));
    }

    public function retire(string $reference): void
    {
        $this->files->delete($this->path($reference));
    }

    private function path(string $reference): FilePath
    {
        if (preg_match(self::REFERENCE, $reference) !== 1) {
            throw IntegrationSecretRefused::notAReference();
        }

        return FilePath::in(Place::IntegrationSecrets, $reference);
    }
}
