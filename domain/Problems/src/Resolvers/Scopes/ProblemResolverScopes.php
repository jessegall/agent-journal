<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemType;

/**
 * The scopes of ProblemResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
 */
trait ProblemResolverScopes
{
    /**
     * Reads keys (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ACTIVE_KEYS = self::scopeOfActiveKeys(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    /**
     * Reads subject (ProblemSubject) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ACTIVE_FOR = self::scopeActiveFor(...);

    public const Closure ACTIVE = self::scopeActive(...);

    public const Closure CLOSED_AS_CLEARED = self::scopeClosedAsCleared(...);

    public const Closure CLOSED_AS_FIXED = self::scopeClosedAsFixed(...);

    /**
     * Reads owner (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IGNORED_BY = self::scopeIgnoredBy(...);

    /**
     * Reads status (ProblemStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLOSED_AS = self::scopeClosedAs(...);

    /**
     * Reads type (ProblemType) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OPEN_OF_TYPE = self::scopeOpenOfType(...);

    public const Closure OPEN = self::scopeOpen(...);

    /**
     * Reads owner (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SHOWN_TO = self::scopeShownTo(...);

    /**
     * Reads owner (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HIDDEN_FROM = self::scopeHiddenFrom(...);

    /**
     * Reads owner (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_IGNORES_BY = self::scopeWithIgnoresBy(...);

    /**
     * Reads severity (ProblemSeverity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SEVERITY = self::scopeOfSeverity(...);

    /**
     * Reads time (CarbonImmutable) and isBefore (bool) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLOSED_SINCE = self::scopeClosedSince(...);

    /**
     * Reads recipient (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HANDED_TO = self::scopeHandedTo(...);

    /**
     * Reads message (RecordIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_MESSAGE = self::scopeWithMessage(...);

    public const Closure SELECT_HANDOFF_MESSAGE = self::scopeSelectHandoffMessage(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure LATEST_CLOSED_FIRST = self::scopeLatestClosedFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfActiveKeys(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->ofActiveKeys($keys), $input->keys);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeActiveFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemSubject $subject) => $query->activeFor($subject), $input->subject);
    }

    public static function scopeActive(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    public static function scopeClosedAsCleared(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->closedAsCleared());
    }

    public static function scopeClosedAsFixed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->closedAsFixed());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeIgnoredBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->ignoredBy($owner), $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeClosedAs(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemStatus $status) => $query->closedAs($status), $input->status);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOpenOfType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemType $type) => $query->openOfType($type), $input->type);
    }

    public static function scopeOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->open());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeShownTo(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->shownTo($owner), $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHiddenFrom(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->hiddenFrom($owner), $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithIgnoresBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->withIgnoresBy($owner), $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfSeverity(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProblemSeverity $severity) => $query->ofSeverity($severity), $input->severity);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeClosedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $time, bool $isBefore) => $query->closedSince($time, $isBefore), $input->time, $input->isBefore);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHandedTo(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->handedTo($recipient), $input->recipient);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithMessage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $message) => $query->withMessage($message), $input->message);
    }

    public static function scopeSelectHandoffMessage(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->selectHandoffMessage());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeLatestClosedFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->latestClosedFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
