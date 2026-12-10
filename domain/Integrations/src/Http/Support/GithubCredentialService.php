<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Deprecated\Actors\ActorReference;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use SensitiveParameter;
use Throwable;

/**
 * Connects a GitHub token the owner gave: GitHub confirms whose it is, the journal seals it for its owner, and the
 * connecting step gets the sealed credential; a step that fails takes the sealed credential with it. The token itself
 * never travels through the bus.
 *
 * @deprecated
 */
final readonly class GithubCredentialService
{
    public function __construct(private GithubCredentialClient $credentials) {}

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
        $sealed = $this->credentials->seal($token, $owner);
        $credential = new VerifiedCredential($sealed->remoteId, $sealed->login, $source, $sealed->reference);

        try {
            $connect($credential);
        } catch (Throwable $unconnected) {
            $this->credentials->erase(new HeldCredentialData($sealed->reference, $owner->text()));

            throw $unconnected;
        }

        return $credential;
    }
}
