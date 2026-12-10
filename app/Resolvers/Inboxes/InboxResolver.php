<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\Concerns\InboxResolverIdeSupport;
use App\Resolvers\Inboxes\Scopes\InboxResolverScopes;
use App\Support\Resolver\ModelResolver;
use Exception;

/**
 * The Inbox records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Inbox>
 */
class InboxResolver extends ModelResolver
{
    use InboxResolverIdeSupport;
    use InboxResolverScopes;

    protected static function missing(string $id): Exception
    {
        return InboxUnavailable::forId($id);
    }
}
