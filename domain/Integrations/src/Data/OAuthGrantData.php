<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Laravel\Mcp\Client\OAuth\Enums\TokenEndpointAuthMethod;
use Laravel\Mcp\Client\OAuth\TokenSet;
use SensitiveParameter;

/**
 * What renews the access token of a remote MCP server: the client the journal signed in as and its refresh token.
 */
final class OAuthGrantData extends JournalData
{
    /**
     * The seconds before its end a token counts as ended, so it does not end on its way.
     */
    private const int SECONDS_AHEAD = 60;

    /**
     * @param  string  $clientId
     * @param  TokenEndpointAuthMethod  $authMethod
     * @param  Option<string>  $clientSecret
     * @param  Option<string>  $refreshToken  none when the service gave none, so signing in again is the only way
     * @param  Option<int>  $expiresAt  the time the access token ends, in seconds
     * @param  Option<string>  $scope
     */
    public function __construct(
        #[ExternalId('mcp server')]
        public readonly string $clientId,
        public readonly TokenEndpointAuthMethod $authMethod,
        #[SensitiveParameter]
        public readonly Option $clientSecret,
        #[SensitiveParameter]
        public readonly Option $refreshToken,
        public readonly Option $expiresAt,
        public readonly Option $scope,
    ) {}

    /**
     * What renews the tokens a server gave.
     */
    public static function fromTokenSet(TokenSet $tokens): self
    {
        return self::from([
            'clientId' => (string) $tokens->clientId,
            'authMethod' => $tokens->tokenEndpointAuthMethod,
            'clientSecret' => $tokens->clientSecret,
            'refreshToken' => $tokens->refreshToken,
            'expiresAt' => $tokens->expiresAt,
            'scope' => $tokens->scope,
        ]);
    }

    /**
     * Whether the access token has ended, or ends within a minute.
     */
    public function hasExpired(): bool
    {
        return $this->expiresAt->filter(
            static fn (int $expiresAt): bool => $expiresAt - self::SECONDS_AHEAD <= now()->getTimestamp(),
        )->isDefined();
    }
}
