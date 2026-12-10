<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Plans\Dtos\Support\PlanListQuery;
use PhpOption\Option;

/**
 * The scopes of PlanResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait PlanResolverScopes
{
    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SHARE_CARDS_AMONG = self::scopeShareCardsAmong(...);

    /**
     * Reads list (PlanListQuery) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LISTED_BY = self::scopeListedBy(...);

    /**
     * Reads focusedPlanId (Option) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LIST_ORDER = self::scopeListOrder(...);

    /**
     * Reads title (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_TITLE = self::scopeWithTitle(...);

    /**
     * Reads number (mixed) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_NUMBER = self::scopeWithNumber(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AMONG_IDS = self::scopeAmongIds(...);

    /**
     * Reads search (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING = self::scopeMatching(...);

    /**
     * Reads states (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATES = self::scopeInStates(...);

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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeShareCardsAmong(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->shareCardsAmong($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, PlanListQuery $list) => $query->listedBy($list), $input->list);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListOrder(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Option $focusedPlanId) => $query->listOrder($focusedPlanId), $input->focusedPlanId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithTitle(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $title) => $query->withTitle($title), $input->title);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithNumber(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, mixed $number) => $query->withNumber($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAmongIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->amongIds($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMatching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $search = null) => $query->matching($search), $input->search);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInStates(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $states) => $query->inStates($states), $input->states);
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

    public function shareCardsAmong(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->shareCardsAmong($ids), $ids));
    }

    public function listedBy(PlanListQuery $list): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, PlanListQuery $list) => $query->listedBy($list), $list));
    }

    public function listOrder(Option $focusedPlanId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Option $focusedPlanId) => $query->listOrder($focusedPlanId), $focusedPlanId));
    }

    public function withTitle(string $title): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $title) => $query->withTitle($title), $title));
    }

    public function withNumber(mixed $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, mixed $number) => $query->withNumber($number), $number));
    }

    public function amongIds(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->amongIds($ids), $ids));
    }

    public function matching(string|null $search = null): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string|null $search = null) => $query->matching($search), $search));
    }

    public function inStates(array $states): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $states) => $query->inStates($states), $states));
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
