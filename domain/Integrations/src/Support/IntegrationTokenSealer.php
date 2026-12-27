<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use SensitiveParameter;

/**
 * Checks a token with its service and seals it for the account's owner.
 */
final readonly class IntegrationTokenSealer
{
    public function __construct(
        private IntegrationClient $client,
        private SecretStorage $secrets,
        private ServiceSwitchReader $switches,
        private KeyDetailsFinder $keys,
    ) {}

    /**
     * The token's identity at the service, the reference of its sealed copy and what the service says of it; refused for
     * a service that is off.
     */
    public function seal(
        IntegrationManifestData $service,
        #[SensitiveParameter] string $token,
        string $owner,
    ): SealedIntegrationToken {
        $this->switches->assertOn($service->key);

        $identity = $this->client->identityOf($service, $token);
        $details = $this->keys->detailsOf($service->key, $service->host, $token);
        $reference = $this->secrets->seal($token, $owner);

        return new SealedIntegrationToken($identity, $reference, $details);
    }
}
