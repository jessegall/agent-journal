<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Scopes;

use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of UserResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait UserResolverScopes
{
    public const Closure PRESENT_AT = self::scopePresentAt(...);

    public const Closure WITH_EMAIL = self::scopeWithEmail(...);

    public const Closure ENABLED = self::scopeEnabled(...);

    public const Closure BY_NAME = self::scopeByName(...);

    public const Closure BY_ID = self::scopeById(...);

    public const Closure HOLDING_DEFAULT_INBOX = self::scopeHoldingDefaultInbox(...);

    public const Closure DEFAULT_INBOX_IDS = self::scopeDefaultInboxIds(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePresentAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->presentAt($observedAt, $window), $input->observedAt, $input->window);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithEmail(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $email) => $query->withEmail($email), $input->email);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeEnabled(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->enabled());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByName(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byName());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeById(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byId());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingDefaultInbox(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDefaultInboxIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds());
    }
}
