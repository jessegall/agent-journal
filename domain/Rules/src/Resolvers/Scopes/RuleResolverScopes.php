<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Rules\Dtos\Support\RuleListQuery;

/**
 * The scopes of RuleResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait RuleResolverScopes
{
    /**
     * Reads list (RuleListQuery) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LISTED_BY = self::scopeListedBy(...);

    /**
     * Reads search (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING = self::scopeMatching(...);

    /**
     * Reads statuses (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATUSES = self::scopeInStatuses(...);

    public const Closure AWAITING_REVIEW = self::scopeAwaitingReview(...);

    public const Closure ACTIVE = self::scopeActive(...);

    public const Closure REMINDED_OLDEST_FIRST = self::scopeRemindedOldestFirst(...);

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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RuleListQuery $list) => $query->listedBy($list), $input->list);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMatching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $search) => $query->matching($search), $input->search);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInStatuses(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $statuses) => $query->inStatuses($statuses), $input->statuses);
    }

    public static function scopeAwaitingReview(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->awaitingReview());
    }

    public static function scopeActive(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    public static function scopeRemindedOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->remindedOldestFirst());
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

    public function listedBy(RuleListQuery $list): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RuleListQuery $list) => $query->listedBy($list), $list));
    }

    public function matching(string $search): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $search) => $query->matching($search), $search));
    }

    public function inStatuses(array $statuses): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $statuses) => $query->inStatuses($statuses), $statuses));
    }

    public function awaitingReview(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->awaitingReview()));
    }

    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->active()));
    }

    public function remindedOldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->remindedOldestFirst()));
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
