<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\Concerns\RuleResolverIdeSupport;
use Domain\Rules\Resolvers\Scopes\RuleResolverScopes;
use Exception;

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
    use RuleResolverIdeSupport;
    use RuleResolverScopes;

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

    /**
     * Every rule, newest first.
     *
     * @return ScopedRecordSelection<Rule>
     */
    public static function newestFirst(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
