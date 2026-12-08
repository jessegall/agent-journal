<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use PhpOption\Option;

/**
 * The scopes of CommentResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait CommentResolverScopes
{
    public const Closure ON_TARGET = self::scopeOnTarget(...);

    public const Closure PUBLIC_EXCERPTS = self::scopePublicExcerpts(...);

    public const Closure SUBMITTED_AS = self::scopeSubmittedAs(...);

    public const Closure WITH_ANCHOR = self::scopeWithAnchor(...);

    public const Closure LATER_THAN = self::scopeLaterThan(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->onTarget($type, $id), $input->type, $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePublicExcerpts(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $parent, Option $cursor, int $characters, int $count) => $query->publicExcerpts($parent, $cursor, $characters, $count), $input->parent, $input->cursor, $input->characters, $input->count);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSubmittedAs(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $key) => $query->submittedAs($author, $key), $input->author, $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAnchor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withAnchor());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLaterThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $writtenAt, string $id) => $query->laterThan($writtenAt, $id), $input->writtenAt, $input->id);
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
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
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
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }
}
