<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationOccurrence;
use App\Resolvers\Notifications\Concerns\NotificationOccurrenceResolverIdeSupport;
use App\Resolvers\Notifications\Scopes\NotificationOccurrenceResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The NotificationOccurrence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationOccurrence>
 */
class NotificationOccurrenceResolver extends ModelResolver
{
    use NotificationOccurrenceResolverIdeSupport;
    use NotificationOccurrenceResolverScopes;
}
