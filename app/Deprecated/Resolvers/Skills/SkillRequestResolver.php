<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\Models\SkillRequest;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRequest>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SkillRequestResolver<T> byId(string $id)
 * @method SkillRequestResolver<T> byIds(list<string> $ids)
 * @method SkillRequestResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SkillRequestResolver<T> ignoringMissing()
 * @method SkillRequestResolver<T> ofRequest(string $requestId)
 * @method SkillRequestResolver<T> byActor(ActorReference $actor)
 * @method SkillRequestResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SkillRequestResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SkillRequestResolver<T> oldestFirst()
 * @method SkillRequestResolver<T> newestFirst()
 * @method SkillRequestResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SkillRequestResolver<T> ofSkill(string $skillId)
 *
 * @deprecated
 */
class SkillRequestResolver extends ModelResolver
{
    /**
     * @return class-string<SkillRequest>
     */
    public static function modelClass(): string
    {
        return SkillRequest::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SkillRequestResolver<SkillRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SkillRequestResolver<Option<SkillRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillRequestResolver<Collection<int, SkillRequest>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
