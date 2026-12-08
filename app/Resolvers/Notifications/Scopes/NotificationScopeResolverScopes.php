<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of NotificationScopeResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait NotificationScopeResolverScopes
{
    public const Closure PENDING_MARK_ALL = self::scopePendingMarkAll(...);

    public const Closure OF_RECIPIENT = self::scopeOfRecipient(...);

    public const Closure OF_USERS = self::scopeOfUsers(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePendingMarkAll(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pendingMarkAll());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRecipient(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key, ActorReference $recipient) => $query->ofRecipient($key, $recipient), $input->key, $input->recipient);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfUsers(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->ofUsers());
    }
}
