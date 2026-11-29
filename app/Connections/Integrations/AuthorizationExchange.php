<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Connections\Integrations\Enums\RevokeProfile;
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
        return $this->grantFrom($policy, [
            'grant_type' => 'authorization_code',
            'client_id' => $policy->clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
        ]);
    }

    /**
     * Renews a grant with its refresh token at the same approved token recipient; a refusal says whether it is final.
     */
    public function refresh(
        IntegrationPolicy $policy,
        #[SensitiveParameter]
        string $clientSecret,
        #[SensitiveParameter]
        string $refreshToken,
    ): GrantBundle {
        return $this->grantFrom($policy, [
            'grant_type' => 'refresh_token',
            'client_id' => $policy->clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
        ]);
    }

    /**
     * Revokes the grant at the approved revoke recipient, the way the module declares; only a success or the
     * provider's answer that the token is already gone confirms it.
     */
    public function revoke(
        IntegrationPolicy $policy,
        RevokeProfile $profile,
        #[SensitiveParameter]
        string $clientSecret,
        GrantBundle $grant,
    ): void {
        $revoke = $policy->recipient(RecipientPurpose::Revoke, 'revoke');
        $request = $this->transport->pinned($revoke)->acceptJson()->timeout(self::TIMEOUT_SECONDS);
        $token = $grant->refreshToken !== '' ? $grant->refreshToken : $grant->accessToken;
        $response = match ($profile) {
            RevokeProfile::GithubGrant => $request
                ->withBasicAuth($policy->clientId, $clientSecret)
                ->delete($revoke->url(), ['access_token' => $grant->accessToken]),
            RevokeProfile::FormToken => $request->asForm()->post($revoke->url(), ['token' => $token]),
            RevokeProfile::FormClientToken => $request->asForm()->post($revoke->url(), [
                'token' => $token,
                'client_id' => $policy->clientId,
                'client_secret' => $clientSecret,
            ]),
        };

        if (! $response->successful() && $response->status() !== 404) {
            throw IntegrationExchangeFailed::tokenRefused($response->status());
        }
    }

    /**
     * @param  array<string, string>  $form
     */
    private function grantFrom(IntegrationPolicy $policy, #[SensitiveParameter] array $form): GrantBundle
    {
        $token = $policy->recipient(RecipientPurpose::Token, 'token');
        $request = $this->transport->pinned($token)->asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS);
        $response = $request->post($token->url(), $form);

        if (! $response->successful()) {
            throw $response->status() === 400 || $response->status() === 401
                ? IntegrationExchangeFailed::grantRefused($response->status())
                : IntegrationExchangeFailed::tokenRefused($response->status());
        }

        $accessToken = $response->json('access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw IntegrationExchangeFailed::unexpectedAnswer('access token');
        }

        $expiresIn = $response->json('expires_in');
        $scope = $response->json('scope');
        $refreshToken = $response->json('refresh_token');

        return new GrantBundle(
            $accessToken,
            is_string($refreshToken) ? $refreshToken : '',
            is_int($expiresIn) ? time() + $expiresIn : 0,
            is_string($scope) ? array_values(array_filter(preg_split('/[ ,]+/', $scope) ?: [])) : [],
        );
    }
}
