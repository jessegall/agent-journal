<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of InboxMemberSetResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait InboxMemberSetResolverScopes
{
    public const Closure FOR_INBOX = self::scopeForInbox(...);

    public const Closure INBOX_ID_OF = self::scopeInboxIdOf(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForInbox(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInboxIdOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $memberKey) => $query->inboxIdOf($memberKey), $input->memberKey);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }
}
