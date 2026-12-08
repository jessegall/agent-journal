<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of InboxMemberSetResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait InboxMemberSetResolverScopes
{
    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_INBOX = self::scopeForInbox(...);

    /**
     * Reads memberKey (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure INBOX_ID_OF = self::scopeInboxIdOf(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInboxIdOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $memberKey) => $query->inboxIdOf($memberKey), $input->memberKey);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }
}
