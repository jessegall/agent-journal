<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;

/**
 * How a clone authenticates with the provider's Git service: the user name a token goes with, and the address the
 * repositories live under.
 */
final readonly class GitDeclaration
{
    private function __construct(public string $username, public EndpointTemplate $base) {}

    public static function read(ManifestFields $fields, AddressDeclaration $addresses): self
    {
        $fields->onlyMembers(['username', 'base']);

        return new self(
            $fields->matching('username', '~^[A-Za-z0-9_-]+$~', 'a plain user name'),
            $addresses->endpoint($fields, 'base'),
        );
    }
}
