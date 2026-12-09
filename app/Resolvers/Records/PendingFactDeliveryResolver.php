<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\Concerns\PendingFactDeliveryResolverIdeSupport;
use App\Resolvers\Records\Scopes\PendingFactDeliveryResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 */
class PendingFactDeliveryResolver extends ModelResolver
{
    use PendingFactDeliveryResolverIdeSupport;
    use PendingFactDeliveryResolverScopes;
}
