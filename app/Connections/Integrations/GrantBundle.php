<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationSecretRefused;
use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * The credentials one authorization returned: the access token, the refresh token where the provider gives one, when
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
        public string $refreshToken,
        public int $expiresAt,
        public array $scopes,
    ) {}

    /**
     * @param  array{accessToken: string, refreshToken: string, expiresAt: int, scopes: list<string>}  $fields
     */
    public static function fromSealed(#[SensitiveParameter] array $fields): self
    {
        return new self($fields['accessToken'], $fields['refreshToken'], $fields['expiresAt'], $fields['scopes']);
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
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['accessToken' => '[hidden]', 'refreshToken' => '[hidden]'];
    }

    /**
     * @return never
     */
    /**
     * Whether the access token runs out within the given seconds; a grant without an expiry never does.
     */
    public function expiresWithin(CarbonImmutable $now, int $seconds): bool
    {
        return $this->expiresAt > 0 && $this->expiresAt - $now->getTimestamp() < $seconds;
    }

    public function __serialize(): array
    {
        throw IntegrationSecretRefused::serialized();
    }
}
