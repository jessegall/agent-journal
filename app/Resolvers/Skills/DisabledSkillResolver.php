<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\DisabledSkillResolverIdeSupport;
use App\Resolvers\Skills\Scopes\DisabledSkillResolverScopes;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DisabledSkill>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static DisabledSkillResolver<DisabledSkill> one(string $id)
 * @method static DisabledSkillResolver<Option<DisabledSkill>> option(string $id)
 * @method static DisabledSkillResolver<Collection<int, DisabledSkill>> collection(string|iterable ...$ids)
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
}
