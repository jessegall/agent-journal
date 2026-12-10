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
use Domain\Scripts\Models\ScriptTemplate;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTemplate>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ScriptTemplateResolver<T> byId(string $id)
 * @method ScriptTemplateResolver<T> byIds(list<string> $ids)
 * @method ScriptTemplateResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptTemplateResolver<T> ignoringMissing()
 * @method ScriptTemplateResolver<T> acrossActors()
 * @method ScriptTemplateResolver<T> ownedBy(ActorReference $actor)
 * @method ScriptTemplateResolver<T> byActor(ActorReference $actor)
 * @method ScriptTemplateResolver<T> acrossOwners()
 * @method ScriptTemplateResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptTemplateResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptTemplateResolver<T> oldestFirst()
 * @method ScriptTemplateResolver<T> newestFirst()
 * @method ScriptTemplateResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ScriptTemplateResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ScriptTemplateResolver<ScriptTemplate>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ScriptTemplateResolver<Option<ScriptTemplate>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptTemplateResolver<Collection<int, ScriptTemplate>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
