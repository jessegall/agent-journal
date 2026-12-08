<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use PhpOption\Option;

/**
 * The scopes of CommentResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait CommentResolverScopes
{
    /**
     * Reads type (string) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_TARGET = self::scopeOnTarget(...);

    /**
     * Reads parent (RecordIdentity), cursor (Option), characters (int) and count (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PUBLIC_EXCERPTS = self::scopePublicExcerpts(...);

    /**
     * Reads author (ActorReference) and key (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SUBMITTED_AS = self::scopeSubmittedAs(...);

    public const Closure WITH_ANCHOR = self::scopeWithAnchor(...);

    /**
     * Reads writtenAt (CarbonImmutable) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LATER_THAN = self::scopeLaterThan(...);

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

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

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
    public static function scopeOnTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->onTarget($type, $id), $input->type, $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePublicExcerpts(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $parent, Option $cursor, int $characters, int $count) => $query->publicExcerpts($parent, $cursor, $characters, $count), $input->parent, $input->cursor, $input->characters, $input->count);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSubmittedAs(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $key) => $query->submittedAs($author, $key), $input->author, $input->key);
    }

    public static function scopeWithAnchor(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withAnchor());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLaterThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $writtenAt, string $id) => $query->laterThan($writtenAt, $id), $input->writtenAt, $input->id);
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

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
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
