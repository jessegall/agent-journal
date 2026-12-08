<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\Scopes\ProblemResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Problem>
 */
class ProblemResolver extends ModelResolver
{
    use ProblemResolverScopes;

    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }

    /**
     * The Problem of the id; a missing one is refused by name.
     *
     * @return ProblemResolver<Problem>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Problem of the id, or none.
     *
     * @return ProblemResolver<Option<Problem>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Problem of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProblemResolver<Collection<int, Problem>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * How many problems closed with this status.
     *
     * @return ProblemResolver<int>
     */
    public static function countClosedAs(ProblemStatus $status): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountClosedAs($query, $status));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountClosedAs(JournalBuilder $query, ProblemStatus $status): int
    {
        return $query->closedAs($status)->count();
    }

    /**
     * How many active problems the owner hid.
     *
     * @return ProblemResolver<int>
     */
    public static function countHiddenFrom(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountHiddenFrom($query, $owner));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountHiddenFrom(JournalBuilder $query, ActorReference $owner): int
    {
        return $query->active()->hiddenFrom($owner)->count();
    }
}
