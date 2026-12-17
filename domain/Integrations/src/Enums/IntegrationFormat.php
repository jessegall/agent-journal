<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a service signs in and reads: a bearer token with GET requests, or a raw key with GraphQL queries.
 */
enum IntegrationFormat: string
{
    use ComparesSelf;
    case BearerGet = 'bearer_get';
    case KeyGraphql = 'key_graphql';
}
