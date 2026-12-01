<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Data\SealedGrantData;
use App\Connections\Exceptions\IntegrationSecretRefused;
use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * The credentials one authorization returned: the access token, the refresh token where the provider gives one (none
 * otherwise), when
 * the access token expires and the scopes it carries. It is sealed before anything else sees it, is never serialized
 * into a job, session or log, and shows no value when dumped.
 */
final readonly class GrantBundle
{
    /**
     * @param  list<string>  $scopes
     */
    public function __construct(
        #[SensitiveParameter]
        public string $accessToken,
        #[SensitiveParameter]
        public string|null $refreshToken,
        public int $expiresAt,
        public array $scopes,
    ) {}

    /**
     * A token handed over whole, such as the GitHub CLI's: nothing refreshes it, it sets no expiry and its scopes are the
     * sign-in's own.
     */
    public static function ofToken(#[SensitiveParameter] string $accessToken): self
    {
        return new self($accessToken, refreshToken: null, expiresAt: 0, scopes: []);
    }

    public static function fromSealed(#[SensitiveParameter] SealedGrantData $sealed): self
    {
        return new self($sealed->accessToken, $sealed->refreshToken, $sealed->expiresAt, $sealed->scopes);
    }

    /**
     * The bundle as the cipher seals it; never written anywhere unsealed.
     */
    public function toSealedJson(): string
    {
        return json_encode([
            'accessToken' => $this->accessToken,
            'refreshToken' => $this->refreshToken,
            'expiresAt' => $this->expiresAt,
            'scopes' => $this->scopes,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * Whether the access token runs out within the given seconds; a grant without an expiry never does.
     */
    public function expiresWithin(CarbonImmutable $now, int $seconds): bool
    {
        return $this->expiresAt > 0 && $this->expiresAt - $now->getTimestamp() < $seconds;
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return [
            'accessToken' => '[hidden]',
            'refreshToken' => '[hidden]',
        ];
    }

    /**
     * @return never
     */
    public function __serialize(): array
    {
        throw IntegrationSecretRefused::serialized();
    }
}
