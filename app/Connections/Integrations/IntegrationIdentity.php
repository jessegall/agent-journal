<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\IdentityProfile;
use App\Connections\Integrations\Enums\RecipientPurpose;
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
    public function read(IntegrationPolicy $policy, IntegrationDefinition $definition, #[SensitiveParameter] string $accessToken): array
    {
        $identity = $policy->recipient(RecipientPurpose::Identity, 'identity');
        $request = $this->transport->pinned($identity)->withToken($accessToken)->acceptJson()->timeout(10);
        $response = $definition->identity->profile === IdentityProfile::Graphql
            ? $request->post($identity->url(), ['query' => $definition->identity->query])
            : $request->get($identity->url());

        if (! $response->successful() || $response->json('errors') !== null) {
            throw IntegrationExchangeFailed::identityUnreadable();
        }

        $answer = $response->json();
        $bindings = $definition->identity->bindings;
        $subject = $this->at($answer, $bindings['subject']);
        $label = $this->at($answer, $bindings['label']);

        if ($subject === '' || $label === '') {
            throw IntegrationExchangeFailed::identityUnreadable();
        }

        return [
            'subject' => $subject,
            'label' => $label,
            'tenant' => isset($bindings['tenant']) ? $this->at($answer, $bindings['tenant']) : ExternalAuthorization::NO_TENANT,
        ];
    }

    private function at(mixed $answer, string $pointer): string
    {
        foreach (array_slice(explode('/', $pointer), 1) as $segment) {
            $key = str_replace(['~1', '~0'], ['/', '~'], $segment);

            if (! is_array($answer) || ! array_key_exists($key, $answer)) {
                return '';
            }

            $answer = $answer[$key];
        }

        return is_string($answer) || is_int($answer) ? (string) $answer : '';
    }
}
