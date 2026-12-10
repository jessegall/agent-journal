<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Enums\AttentionStatus;

/**
 * The scopes of DocumentResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait DocumentResolverScopes
{
    public const Closure LIBRARY_ENTRIES = self::scopeLibraryEntries(...);

    public const Closure AS_LIBRARY_ENTRIES = self::scopeAsLibraryEntries(...);

    public const Closure SHARED_PUBLISHED = self::scopeSharedPublished(...);

    public const Closure WITH_PUBLISHED_REVISION = self::scopeWithPublishedRevision(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_NUMBER = self::scopeWithNumber(...);

    /**
     * Reads author (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_DRAFT_HELD_BY = self::scopeWithDraftHeldBy(...);

    public const Closure WITH_CURRENT_REVISION_CARD = self::scopeWithCurrentRevisionCard(...);

    /**
     * Reads status (AttentionStatus|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_ATTENTION = self::scopeInAttention(...);

    /**
     * Reads actor (Actor) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    /**
     * Reads from (CarbonImmutable) and until (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CHANGED_BETWEEN = self::scopeChangedBetween(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    /**
     * Reads reference (int|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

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

    public static function scopeLibraryEntries(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->libraryEntries());
    }

    public static function scopeAsLibraryEntries(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries());
    }

    public static function scopeSharedPublished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sharedPublished());
    }

    public static function scopeWithPublishedRevision(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withPublishedRevision());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithNumber(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->withNumber($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithDraftHeldBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author) => $query->withDraftHeldBy($author), $input->author);
    }

    public static function scopeWithCurrentRevisionCard(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withCurrentRevisionCard());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInAttention(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AttentionStatus|null $status = null) => $query->inAttention($status), $input->status);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOwnedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Actor $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeChangedBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->changedBetween($from, $until), $input->from, $input->until);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNumberedInJournal(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithReference(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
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

    public function libraryEntries(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->libraryEntries()));
    }

    public function asLibraryEntries(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries()));
    }

    public function withPublishedRevision(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withPublishedRevision()));
    }

    public function withNumber(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->withNumber($number), $number));
    }

    public function withDraftHeldBy(ActorReference $author): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $author) => $query->withDraftHeldBy($author), $author));
    }

    public function withCurrentRevisionCard(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withCurrentRevisionCard()));
    }

    public function inAttention(AttentionStatus|null $status = null): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AttentionStatus|null $status = null) => $query->inAttention($status), $status));
    }

    public function ownedBy(Actor $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Actor $actor) => $query->ownedBy($actor), $actor));
    }

    public function changedBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->changedBetween($from, $until), $from, $until));
    }

    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $number));
    }

    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $reference));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function inProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $projectId));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }
}
