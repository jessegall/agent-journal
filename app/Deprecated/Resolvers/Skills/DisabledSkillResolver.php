<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\Models\DisabledSkill;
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
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DisabledSkill>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method DisabledSkillResolver<T> byId(string $id)
 * @method DisabledSkillResolver<T> byIds(list<string> $ids)
 * @method DisabledSkillResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method DisabledSkillResolver<T> ignoringMissing()
 * @method DisabledSkillResolver<T> ofSkill(string $skillKey)
 * @method DisabledSkillResolver<T> listed()
 * @method DisabledSkillResolver<T> byActor(ActorReference $actor)
 * @method DisabledSkillResolver<T> createdBefore(CarbonImmutable $moment)
 * @method DisabledSkillResolver<T> createdAfter(CarbonImmutable $moment)
 * @method DisabledSkillResolver<T> oldestFirst()
 * @method DisabledSkillResolver<T> newestFirst()
 * @method DisabledSkillResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class DisabledSkillResolver extends ModelResolver
{
    /**
     * @return class-string<DisabledSkill>
     */
    public static function modelClass(): string
    {
        return DisabledSkill::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return DisabledSkillResolver<DisabledSkill>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return DisabledSkillResolver<Option<DisabledSkill>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
