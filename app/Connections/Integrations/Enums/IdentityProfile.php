<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * How the journal reads the provider account an authorization belongs to.
 */
enum IdentityProfile: string
{
    case JsonGet = 'json_get';
    case Graphql = 'graphql';
}
