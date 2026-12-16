<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Dto\SealedGithubToken;
use SensitiveParameter;

/**
 * Queries GitHub for who a token belongs to and seals it for its owner; refused when GitHub does not accept the token.
 */
final readonly class GithubTokenSealer
{
    public function __construct(private GithubClient $github, private SecretStorage $secrets) {}

    /**
     * The token's identity and the reference of its sealed copy.
     */
    public function seal(#[SensitiveParameter] string $token, string $owner): SealedGithubToken
    {
        $identity = $this->github->identityOf($token);
        $reference = $this->secrets->seal($token, $owner);

        return SealedGithubToken::from(['identity' => $identity, 'reference' => $reference]);
    }
}
