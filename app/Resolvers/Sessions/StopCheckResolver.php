<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Models\Support\AgentSessionScope;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Sessions\Scopes\StopCheckResolverScopes;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The StopCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StopCheck>
 */
class StopCheckResolver extends ModelResolver
{
    use StopCheckResolverScopes;

    /**
     * @return class-string<StopCheck>
     */
    public static function modelClass(): string
    {
        return StopCheck::class;
    }

    /**
     * The StopCheck of the id; a missing one is refused by name.
     *
     * @return StopCheckResolver<StopCheck>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The StopCheck of the id, or none.
     *
     * @return StopCheckResolver<Option<StopCheck>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every StopCheck of the ids, in key order; a missing one is refused by name.
     *
     * @return StopCheckResolver<Collection<int, StopCheck>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The check of this stop, whichever session's.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    public static function forStop(StopIdentity $stop): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->ofStop($stop));
    }

    /**
     * The stop check with this id and its results.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    public static function withIdAndResults(string $attemptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($attemptId));
    }
}
