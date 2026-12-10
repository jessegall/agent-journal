<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Rules\Dtos\Support\RuleListQuery;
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
 * Written by php tools/refactor resolver-methods:
 *
 * @method RuleResolver<T> byId(string $id)
 * @method RuleResolver<T> byIds(list<string> $ids)
 * @method RuleResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method RuleResolver<T> ignoringMissing()
 * @method RuleResolver<T> listedBy(RuleListQuery $list)
 * @method RuleResolver<T> awaitingReview()
 * @method RuleResolver<T> active()
 * @method RuleResolver<T> remindedOldestFirst()
 * @method RuleResolver<T> numberedInJournal(int $number)
 * @method RuleResolver<T> withReference(string|int $reference)
 * @method RuleResolver<T> oldestFirst()
 * @method RuleResolver<T> newestFirst()
 * @method RuleResolver<T> acrossProjects()
 * @method RuleResolver<T> createdBefore(CarbonImmutable $moment)
 * @method RuleResolver<T> createdAfter(CarbonImmutable $moment)
 * @method RuleResolver<T> updatedSince(CarbonImmutable $moment)
 * @method RuleResolver<T> ofReplacedRule(string $replacedRuleId)
 * @method RuleResolver<T> ofNumberGroup(string $numberGroupId)
 * @method RuleResolver<T> ofProject(string $projectId)
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return RuleResolver<Rule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return RuleResolver<Option<Rule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RuleResolver<Collection<int, Rule>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RuleResolver<LengthAwarePaginator<int, Rule>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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

    /**
     * The refusal of an id no Rule has.
     */
    protected static function missing(string $id): Exception
    {
        return RuleMissing::withId($id);
    }
}
