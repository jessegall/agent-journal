<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\IntegrationIdentity;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use SensitiveParameter;

/**
 * Asks a service, at the host its file names, who a token belongs to.
 */
final readonly class IntegrationClient
{
    /**
     * The seconds the journal waits for the service.
     */
    private const int SECONDS_LIMIT = 20;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * Who the service says the token belongs to; refused when it does not accept the token or leaves the id or the
     * login out.
     */
    public function identityOf(
        IntegrationManifestData $service,
        #[SensitiveParameter] string $token,
    ): IntegrationIdentity {
        if (! $service->signsInWithBearer()) {
            throw IntegrationAccountRefused::unavailable();
        }

        $response = $this->http->request()
            ->baseUrl("https://{$service->host}")
            ->withToken($token)
            ->acceptJson()
            ->timeout(self::SECONDS_LIMIT)
            ->get($service->signIn->identity);

        $remoteId = $response->json($service->signIn->subject);
        $login = $response->json($service->signIn->login);
        $isNamed = is_scalar($remoteId) && is_string($login) && "{$remoteId}" !== '' && $login !== '';
        $isKnown = $response->successful() && $isNamed;

        if (! $isKnown) {
            throw IntegrationAccountRefused::tokenRefused($service->name);
        }

        return IntegrationIdentity::from(['remoteId' => "{$remoteId}", 'login' => $login]);
    }
}
