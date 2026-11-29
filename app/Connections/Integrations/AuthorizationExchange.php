<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\RecipientPurpose;
use SensitiveParameter;

/**
 * Exchanges an authorization code once, at the approved token recipient only, pinned to its checked address with no
 * redirect, and answers the returned grant; the code, the client secret and the verifier never leave this call.
 */
final readonly class AuthorizationExchange
{
    private const int TIMEOUT_SECONDS = 10;

    public function __construct(private IntegrationTransport $transport) {}

    public function exchange(
        IntegrationPolicy $policy,
        #[SensitiveParameter]
        string $clientSecret,
        #[SensitiveParameter]
        string $code,
        string $redirectUri,
        #[SensitiveParameter]
        string $verifier,
    ): GrantBundle {
        $token = $policy->recipient(RecipientPurpose::Token, 'token');
        $request = $this->transport->pinned($token)->asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS);
        $response = $request->post($token->url(), [
            'grant_type' => 'authorization_code',
            'client_id' => $policy->clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
        ]);

        if (! $response->successful()) {
            throw IntegrationExchangeFailed::tokenRefused($response->status());
        }

        $accessToken = $response->json('access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw IntegrationExchangeFailed::unexpectedAnswer('access token');
        }

        $expiresIn = $response->json('expires_in');
        $scope = $response->json('scope');

        return new GrantBundle(
            $accessToken,
            is_string($response->json('refresh_token')) ? (string) $response->json('refresh_token') : '',
            is_int($expiresIn) ? time() + $expiresIn : 0,
            is_string($scope) ? array_values(array_filter(preg_split('/[ ,]+/', $scope) ?: [])) : [],
        );
    }
}
