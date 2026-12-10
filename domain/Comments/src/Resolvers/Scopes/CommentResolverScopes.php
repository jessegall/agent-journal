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
 * The scopes of CommentResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait CommentResolverScopes
{
    /**
     * Reads target (RecordIdentity) and page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_TARGET_ID_PAGE = self::scopeOnTargetIdPage(...);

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
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnTargetIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $target, IdListPage $page) => $query->onTargetIdPage($target, $page), $input->target, $input->page);
    }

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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function onTargetIdPage(RecordIdentity $target, IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $target, IdListPage $page) => $query->onTargetIdPage($target, $page), $target, $page));
    }

    public function onTarget(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->onTarget($type, $id), $type, $id));
    }

    public function publicExcerpts(RecordIdentity $parent, Option $cursor, int $characters, int $count): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $parent, Option $cursor, int $characters, int $count) => $query->publicExcerpts($parent, $cursor, $characters, $count), $parent, $cursor, $characters, $count));
    }

    public function submittedAs(ActorReference $author, string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $key) => $query->submittedAs($author, $key), $author, $key));
    }

    public function laterThan(CarbonImmutable $writtenAt, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $writtenAt, string $id) => $query->laterThan($writtenAt, $id), $writtenAt, $id));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}
