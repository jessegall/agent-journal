<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\RevokeProfile;
use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;

/**
 * How and where a grant is revoked at the provider.
 */
final readonly class RevokeDeclaration
{
    private function __construct(public RevokeProfile $profile, public EndpointTemplate $endpoint) {}

    public static function read(ManifestFields $fields, AddressDeclaration $addresses): self
    {
        $fields->onlyMembers(['profile', 'url']);

        return new self($fields->oneOf('profile', RevokeProfile::class), $addresses->endpoint($fields, 'url'));
    }
}
