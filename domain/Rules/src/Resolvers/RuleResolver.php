<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\Generated\RuleResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Rule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Rule>
 *
 * @method static ScopedRecords<Rule, RuleResolver<Rule> & RecordResolver<Rule>, RuleResolver<Option<Rule>> & OptionResolver<Rule>, RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>, RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>> byId(string $ruleId)
 * @method static ScopedRecords<Rule, RuleResolver<Rule> & RecordResolver<Rule>, RuleResolver<Option<Rule>> & OptionResolver<Rule>, RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>, RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>> numbered(int $number)
 */
class RuleResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RuleResolverMakers<T>
     */
    use RuleResolverMakers;

    /**
     * The rule read under its row lock, for a change that must happen once.
     *
     * @return ScopedRecords<Rule, RuleResolver<Rule> & RecordResolver<Rule>, RuleResolver<Option<Rule>> & OptionResolver<Rule>, RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>, RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>>
     */
    protected static function scopeById(string $ruleId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ruleId))
            ->refusing(RuleMissing::withId($ruleId));
    }

    /**
     * The owner key of the rule's own project, the owner an approval names when it chooses no other.
     *
     * @return RuleResolver<string>
     */
    public static function ownerKeyOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOwnerKeyOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Rule>  $query
     */
    private static function readOwnerKeyOf(JournalBuilder $query, string $id): string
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
        return new self(static fn (JournalBuilder $query) => self::readActiveOldestFirst($query));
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
     * @return ScopedRecords<Rule, RuleResolver<Rule> & RecordResolver<Rule>, RuleResolver<Option<Rule>> & OptionResolver<Rule>, RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>, RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>>
     */
    protected static function scopeNumbered(int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
