<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemType;

/**
 * The scopes of ProblemResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProblemResolverScopes
{
    public const Closure OF_ACTIVE_KEYS = self::scopeOfActiveKeys(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure ACTIVE_FOR = self::scopeActiveFor(...);

    public const Closure ACTIVE = self::scopeActive(...);

    public const Closure CLOSED_AS = self::scopeClosedAs(...);

    public const Closure OPEN_OF_TYPE = self::scopeOpenOfType(...);

    public const Closure OPEN = self::scopeOpen(...);

    public const Closure SHOWN_TO = self::scopeShownTo(...);

    public const Closure HIDDEN_FROM = self::scopeHiddenFrom(...);

    public const Closure WITH_IGNORES_BY = self::scopeWithIgnoresBy(...);

    public const Closure OF_SEVERITY = self::scopeOfSeverity(...);

    public const Closure CLOSED_SINCE = self::scopeClosedSince(...);

    public const Closure HANDED_TO = self::scopeHandedTo(...);

    public const Closure WITH_MESSAGE = self::scopeWithMessage(...);

    public const Closure WITH_HANDOFF_MESSAGE = self::scopeWithHandoffMessage(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure LATEST_CLOSED_FIRST = self::scopeLatestClosedFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfActiveKeys(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->ofActiveKeys($keys), $input->keys);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeActiveFor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemSubject $subject) => $query->activeFor($subject), $input->subject);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeActive(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClosedAs(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemStatus $status) => $query->closedAs($status), $input->status);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOpenOfType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemType $type) => $query->openOfType($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOpen(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->open());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeShownTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->shownTo($owner), $input->owner);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHiddenFrom(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->hiddenFrom($owner), $input->owner);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithIgnoresBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->withIgnoresBy($owner), $input->owner);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfSeverity(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemSeverity $severity) => $query->ofSeverity($severity), $input->severity);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClosedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $time, bool $isBefore) => $query->closedSince($time, $isBefore), $input->time, $input->isBefore);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHandedTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->handedTo($recipient), $input->recipient);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithMessage(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $messageId) => $query->withMessage($messageId), $input->messageId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithHandoffMessage(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withHandoffMessage());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLatestClosedFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->latestClosedFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
