<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Inboxes\Concerns\InboxResolverIdeSupport;
use App\Resolvers\Inboxes\Scopes\InboxResolverScopes;
use App\Support\IdListPage;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use PhpOption\None;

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

    /**
     * The inbox the member set's address names; none while no inbox holds it.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function addressedTo(InboxMemberGroup $members): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->addressedTo($members));
    }

    /**
     * The named inboxes on this id page, oldest first.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function namedOnPage(IdListPage $page): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->oldestFirst()->onIdPage($page));
    }
}
