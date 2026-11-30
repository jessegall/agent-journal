<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\IdentityProfile;
use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;

/**
 * How the journal reads whose provider account an authorization belongs to: the request, and JSON pointers to the
 * account's subject and label, and to its tenant where the provider has one.
 */
final readonly class IdentityDeclaration
{
    private const array REQUIRED_BINDINGS = [
        'subject',
        'label',
    ];

    private const array BINDINGS = [
        'subject',
        'label',
        'tenant',
    ];

    /**
     * @param  array<string, string>  $bindings  JSON pointers into the identity answer, by what they read
     */
    private function __construct(
        public IdentityProfile $profile,
        public EndpointTemplate $endpoint,
        public string $query,
        public array $bindings,
    ) {}

    public static function read(ManifestFields $fields, AddressDeclaration $addresses): self
    {
        $profile = $fields->oneOf('profile', IdentityProfile::class);

        $fields->onlyMembers($profile === IdentityProfile::Graphql
            ? [
                'profile',
                'endpoint',
                'query',
                'bindings',
            ]
            : [
                'profile',
                'endpoint',
                'bindings',
            ]);

        $bindings = JsonPointers::read($fields, 'bindings');

        foreach (self::REQUIRED_BINDINGS as $required) {
            if (! array_key_exists($required, $bindings)) {
                throw $fields->object('bindings')->refusal($required, 'it is missing');
            }
        }

        foreach (array_keys($bindings) as $binding) {
            if (! in_array($binding, self::BINDINGS, true)) {
                throw $fields->object('bindings')->refusal($binding, 'the identity reads no such value');
            }
        }

        return new self(
            $profile,
            $addresses->endpoint($fields, 'endpoint'),
            $profile === IdentityProfile::Graphql ? $fields->string('query') : '',
            $bindings,
        );
    }
}
