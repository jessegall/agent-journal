<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptRun;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ScriptRunResolver<T> byId(string $id)
 * @method ScriptRunResolver<T> byIds(list<string> $ids)
 * @method ScriptRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptRunResolver<T> ignoringMissing()
 * @method ScriptRunResolver<T> ofWork(string $work)
 * @method ScriptRunResolver<T> underTrigger(string $reference)
 * @method ScriptRunResolver<T> unfinished()
 * @method ScriptRunResolver<T> newestSequenceFirst()
 * @method ScriptRunResolver<T> acrossActors()
 * @method ScriptRunResolver<T> ownedBy(ActorReference $actor)
 * @method ScriptRunResolver<T> byActor(ActorReference $actor)
 * @method ScriptRunResolver<T> acrossOwners()
 * @method ScriptRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptRunResolver<T> oldestFirst()
 * @method ScriptRunResolver<T> newestFirst()
 * @method ScriptRunResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ScriptRunResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptRun>
     */
    public static function modelClass(): string
    {
        return ScriptRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ScriptRunResolver<ScriptRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ScriptRunResolver<Option<ScriptRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptRunResolver<Collection<int, ScriptRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptRunResolver<LengthAwarePaginator<int, ScriptRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
