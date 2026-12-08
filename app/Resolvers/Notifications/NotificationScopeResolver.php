<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\Concerns\NotificationScopeResolverIdeSupport;
use App\Resolvers\Notifications\Scopes\NotificationScopeResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The NotificationScope records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationScope>
 */
class NotificationScopeResolver extends ModelResolver
{
    use NotificationScopeResolverIdeSupport;
    use NotificationScopeResolverScopes;
}
