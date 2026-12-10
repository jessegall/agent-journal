<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Models\SkillGeneration;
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
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillGeneration>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SkillGenerationResolver<T> byId(string $id)
 * @method SkillGenerationResolver<T> byIds(list<string> $ids)
 * @method SkillGenerationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SkillGenerationResolver<T> ignoringMissing()
 * @method SkillGenerationResolver<T> inState(GenerationStatus $status)
 * @method SkillGenerationResolver<T> oldestFirst()
 * @method SkillGenerationResolver<T> newestFirst()
 * @method SkillGenerationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SkillGenerationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SkillGenerationResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SkillGenerationResolver<T> forAgentSession(string $agentSessionId)
 *
 * @deprecated
 */
class SkillGenerationResolver extends ModelResolver
{
    /**
     * @return class-string<SkillGeneration>
     */
    public static function modelClass(): string
    {
        return SkillGeneration::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SkillGenerationResolver<SkillGeneration>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SkillGenerationResolver<Option<SkillGeneration>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillGenerationResolver<Collection<int, SkillGeneration>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
