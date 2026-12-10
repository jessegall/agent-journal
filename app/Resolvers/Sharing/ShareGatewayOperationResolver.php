<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Sharing\Concerns\ShareGatewayOperationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareGatewayOperationResolverScopes;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\ModelResolver;
use Exception;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayOperation>
 */
class ShareGatewayOperationResolver extends ModelResolver
{
    use ShareGatewayOperationResolverIdeSupport;
    use ShareGatewayOperationResolverScopes;

    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
