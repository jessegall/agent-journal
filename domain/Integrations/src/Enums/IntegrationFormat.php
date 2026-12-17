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

    /**
     * Whether a read's source fits this way of reading: a GraphQL field name, or a fixed path with fixed query values.
     */
    public function accepts(string $source): bool
    {
        if ($this->is(self::KeyGraphql)) {
            return preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/', $source) === 1;
        }

        return preg_match('~\A(?:/[A-Za-z0-9_-]+)+(?:\?[a-z_]+=[\w-]+(?:&[a-z_]+=[\w-]+)*)?\z~', $source) === 1;
    }
}
