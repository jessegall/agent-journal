<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\IdentityProfile;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Connections\Integrations\Values\JsonAnswer;
use App\Models\Connections\ExternalAuthorization;
use SensitiveParameter;

/**
 * Reads whose provider account a grant belongs to, at the approved identity recipient, by the module's JSON pointers:
 * its immutable subject, its label and, where the provider has one, its tenant.
 */
final readonly class IntegrationIdentity
{
    public function __construct(private IntegrationTransport $transport) {}

    /**
     * @return array{subject: string, label: string, tenant: string}
     */
    public function read(
        IntegrationPolicy $policy,
        IntegrationDefinition $definition,
        #[SensitiveParameter]
        string $accessToken,
    ): array {
        $identity = $policy->recipient(RecipientPurpose::Identity, 'identity');
        $request = $this->transport->pinned($identity)->withToken($accessToken)->acceptJson()->timeout(10);

        $response = $definition->identity->profile === IdentityProfile::Graphql
            ? $request->post($identity->url(), ['query' => $definition->identity->query])
            : $request->get($identity->url());

        if (! $response->successful() || $response->json('errors') !== null) {
            throw IntegrationExchangeFailed::identityUnreadable();
        }

        $answer = new JsonAnswer($response->json());
        $bindings = $definition->identity->bindings;
        $subject = $answer->textAt($bindings['subject']);
        $label = $answer->textAt($bindings['label']);

        if ($subject === '' || $label === '') {
            throw IntegrationExchangeFailed::identityUnreadable();
        }

        $tenant = array_key_exists('tenant', $bindings)
            ? $answer->textAt($bindings['tenant'])
            : ExternalAuthorization::NO_TENANT;

        return [
            'subject' => $subject,
            'label' => $label,
            'tenant' => $tenant,
        ];
    }
}
