<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Enums\RecipientPurpose;
use SensitiveParameter;

/**
 * The address the browser goes to for the provider's consent: the approved authorize recipient with the client, the
 * fixed redirect, the state and the PKCE challenge of the attempt's verifier, and the module's scopes.
 */
final readonly class AuthorizationRequest
{
    public function url(
        IntegrationPolicy $policy,
        IntegrationDefinition $definition,
        string $redirectUri,
        #[SensitiveParameter]
        string $state,
        #[SensitiveParameter]
        string $verifier,
    ): string {
        $parameters = [
            'client_id' => $policy->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'state' => $state,
            'code_challenge_method' => $definition->auth->pkce->value,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ];

        if ($definition->auth->scopes !== []) {
            $parameters['scope'] = implode($definition->auth->scopeSeparator, $definition->auth->scopes);
        }

        $authorize = $policy->recipient(RecipientPurpose::Authorize, 'authorize')->url();

        return $authorize.'?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }
}
