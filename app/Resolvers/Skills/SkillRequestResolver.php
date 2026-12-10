<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * @method static SkillRequestResolver<SkillRequest> one(string $id)
 * @method static SkillRequestResolver<Option<SkillRequest>> option(string $id)
 * @method static SkillRequestResolver<Collection<int, SkillRequest>> collection(string|iterable<mixed> ...$ids)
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
}
