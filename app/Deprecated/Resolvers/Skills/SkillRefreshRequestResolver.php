<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Skills\Models\SkillRefreshRequest;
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
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRefreshRequest>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SkillRefreshRequestResolver<T> byId(string $id)
 * @method SkillRefreshRequestResolver<T> byIds(list<string> $ids)
 * @method SkillRefreshRequestResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SkillRefreshRequestResolver<T> ignoringMissing()
 * @method SkillRefreshRequestResolver<T> pendingBatch()
 * @method SkillRefreshRequestResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SkillRefreshRequestResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SkillRefreshRequestResolver<T> oldestFirst()
 * @method SkillRefreshRequestResolver<T> newestFirst()
 * @method SkillRefreshRequestResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class SkillRefreshRequestResolver extends ModelResolver
{
    /**
     * @return class-string<SkillRefreshRequest>
     */
    public static function modelClass(): string
    {
        return SkillRefreshRequest::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SkillRefreshRequestResolver<SkillRefreshRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
