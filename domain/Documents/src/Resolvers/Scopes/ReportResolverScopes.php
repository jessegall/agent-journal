<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\Contracts\Actor;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Enums\AttentionStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of ReportResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ReportResolverScopes
{
    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FILED_SHARE_CARDS = self::scopeFiledShareCards(...);

    public const Closure OPEN_FOR_CALLER = self::scopeOpenForCaller(...);

    public const Closure AS_LIBRARY_ENTRIES = self::scopeAsLibraryEntries(...);

    /**
     * Reads words (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IDS_MATCHING = self::scopeIdsMatching(...);

    public const Closure SHARED_PUBLISHED = self::scopeSharedPublished(...);

    /**
     * Reads numbers (array|Builder|Closure) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ANY_NUMBER = self::scopeWithAnyNumber(...);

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

    public const Closure WITH_BODY_BYTES = self::scopeWithBodyBytes(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * Reads words (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING_TEXT = self::scopeMatchingText(...);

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
    public static function scopeFiledShareCards(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->filedShareCards($ids), $input->ids);
    }

    public static function scopeOpenForCaller(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->openForCaller());
    }

    public static function scopeAsLibraryEntries(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeIdsMatching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->idsMatching($words), $input->words);
    }

    public static function scopeSharedPublished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sharedPublished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithAnyNumber(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $numbers) => $query->withAnyNumber($numbers), $input->numbers);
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

    public static function scopeWithBodyBytes(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withBodyBytes());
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
    public static function scopeMatchingText(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->matchingText($words), $input->words);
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

    public function filedShareCards(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->filedShareCards($ids), $ids));
    }

    public function openForCaller(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->openForCaller()));
    }

    public function asLibraryEntries(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries()));
    }

    public function idsMatching(string $words): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->idsMatching($words), $words));
    }

    public function withAnyNumber(array|Builder|Closure $numbers): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $numbers) => $query->withAnyNumber($numbers), $numbers));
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

    public function withBodyBytes(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withBodyBytes()));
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

    public function matchingText(string $words): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->matchingText($words), $words));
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
