<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\Concerns\RuleResolverIdeSupport;
use Domain\Rules\Resolvers\Scopes\RuleResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Rules\Dtos\Support\RuleListQuery;
use Carbon\CarbonImmutable;

/**
 * The Rule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Rule>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static RuleResolver<Rule> one(string $id)
 * @method static RuleResolver<Option<Rule>> option(string $id)
 * @method static RuleResolver<Collection<int, Rule>> collection(string|iterable ...$ids)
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

    protected static function missing(string $id): Exception
    {
        return RuleMissing::withId($id);
    }
}
