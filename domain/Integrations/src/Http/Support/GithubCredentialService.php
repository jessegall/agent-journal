<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Actors\ActorReference;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Support\GithubApi;
use Domain\Integrations\Support\IntegrationCredentialStore;
use SensitiveParameter;
use Throwable;

/**
 * Connects a GitHub token the owner gave: GitHub confirms whose it is, the journal seals it for its owner, and the
 * connecting step gets the sealed credential; a step that fails takes the sealed credential with it. The token itself
 * never travels through the bus.
 */
final readonly class GithubCredentialService
{
    public function __construct(private GithubApi $github, private IntegrationCredentialStore $credentials) {}

    /**
     * @param  callable(VerifiedCredential): mixed  $connect
     *
     * @throws GithubTokenRefused when GitHub refuses the token or does not answer
     */
    public function connect(
        #[SensitiveParameter]
        string $token,
        ActorReference $owner,
        CredentialSource $source,
        callable $connect,
    ): VerifiedCredential {
        $identity = $this->github->identityOf($token);
        $reference = $this->credentials->seal($owner, IntegrationProvider::Github, $token);
        $credential = new VerifiedCredential($identity->remoteId, $identity->login, $source, $reference);

        try {
            $connect($credential);
        } catch (Throwable $unconnected) {
            $this->credentials->erase($reference);

            throw $unconnected;
        }

        return $credential;
    }
}
