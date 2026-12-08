<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\Scopes\RuleResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Rule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Rule>
 */
class RuleResolver extends ModelResolver
{
    use RuleResolverScopes;

    /**
     * @return class-string<Rule>
     */
    public static function modelClass(): string
    {
        return Rule::class;
    }

    /**
     * The Rule of the id; a missing one is refused by name.
     *
     * @return RuleResolver<Rule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Rule of the id, or none.
     *
     * @return RuleResolver<Option<Rule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Rule of the ids, in key order; a missing one is refused by name.
     *
     * @return RuleResolver<Collection<int, Rule>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The owner key of the rule's own project, the owner an approval names when it chooses no other.
     *
     * @return RuleResolver<string>
     */
    public static function ownerKeyFor(string $id): self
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
    public static function activeOldestFirst(): self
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
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * Every rule, newest first.
     *
     * @return ScopedRecordSelection<Rule>
     */
    public static function newestFirst(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * One page of the rules that match the search and statuses, newest first.
     *
     * @param  list<RuleStatus>  $statuses
     * @return ScopedRecordSelection<Rule>
     */
    public static function listedPage(string $search, array $statuses, int $page, int $size): ScopedRecordSelection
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
    public static function countListed(string $search, array $statuses): self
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
    public static function isAnyAwaitingReview(): self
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
    public static function countActive(): self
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
