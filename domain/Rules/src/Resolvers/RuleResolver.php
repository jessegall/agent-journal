<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Rule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Rule>
 *
 * @method RuleResolver<Rule> one(string $id)
 * @method RuleResolver<Option<Rule>> option(string $id)
 * @method RuleResolver collection(string ...$ids)
 * @method RuleResolver paginator(RecordPage $page, string ...$ids)
 * @method RuleResolver<string> ownerKeyFor(string $id)
 * @method RuleResolver<list<Rule>> activeOldestFirst()
 * @method ScopedRecordSelection numbered(int $number)
 * @method ScopedRecordSelection newestFirst()
 * @method ScopedRecordSelection listedPage(string $search, list $statuses, int $page, int $size)
 * @method RuleResolver<int> countListed(string $search, list $statuses)
 * @method RuleResolver<bool> isAnyAwaitingReview()
 * @method RuleResolver<int> countActive()
 *
 * @phpstan-method RuleResolver<Collection<int, Rule>> collection(string ...$ids)
 * @phpstan-method RuleResolver<LengthAwarePaginator<int, Rule>> paginator(RecordPage $page, string ...$ids)
 */
class RuleResolver extends ModelResolver
{
    /**
     * @return class-string<Rule>
     */
    public static function modelClass(): string
    {
        return Rule::class;
    }

    /**
     * The owner key of the rule's own project, the owner an approval names when it chooses no other.
     *
     * @return RuleResolver<string>
     */
    protected static function scopeOwnerKeyFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnerKeyFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     */
    private static function readOwnerKeyFor(JournalBuilder $query, string $id): string
    {
        $record = $query->findOrFail($id);

        return $record->projectOwner()->key();
    }

    /**
     * The active rules, oldest first, with what an agent is reminded of.
     *
     * @return RuleResolver<list<Rule>>
     */
    protected static function scopeActiveOldestFirst(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveOldestFirst($query));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     * @return list<Rule>
     */
    private static function readActiveOldestFirst(JournalBuilder $query): array
    {
        return array_values($query->active()->oldestFirst()->get(['id', 'number', 'text'])->all());
    }

    /**
     * The rule with this journal number.
     *
     * @return ScopedRecordSelection<Rule>
     */
    protected static function scopeNumbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * Every rule, newest first.
     *
     * @return ScopedRecordSelection<Rule>
     */
    protected static function scopeNewestFirst(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * One page of the rules that match the search and statuses, newest first.
     *
     * @param  list<RuleStatus>  $statuses
     * @return ScopedRecordSelection<Rule>
     */
    protected static function scopeListedPage(string $search, array $statuses, int $page, int $size): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->matching($search)
            ->inStatuses($statuses)
            ->orderByDesc('id')
            ->forPage($page, $size));
    }

    /**
     * How many rules match the search and statuses.
     *
     * @param  list<RuleStatus>  $statuses
     * @return RuleResolver<int>
     */
    protected static function scopeCountListed(string $search, array $statuses): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountListed($query, $search, $statuses));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     * @param  list<RuleStatus>  $statuses
     */
    private static function readCountListed(JournalBuilder $query, string $search, array $statuses): int
    {
        return $query->matching($search)->inStatuses($statuses)->count();
    }

    /**
     * Whether any rule waits for review.
     *
     * @return RuleResolver<bool>
     */
    protected static function scopeIsAnyAwaitingReview(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsAnyAwaitingReview($query));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     */
    private static function readIsAnyAwaitingReview(JournalBuilder $query): bool
    {
        return $query->awaitingReview()->exists();
    }

    /**
     * How many rules are active.
     *
     * @return RuleResolver<int>
     */
    protected static function scopeCountActive(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountActive($query));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     */
    private static function readCountActive(JournalBuilder $query): int
    {
        return $query->active()->count();
    }

    protected static function missing(string $id): Exception
    {
        return RuleMissing::withId($id);
    }
}
