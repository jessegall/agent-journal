<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\SkillGenerationResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillGenerationResolverScopes;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Skills\Enums\GenerationStatus;
use Carbon\CarbonImmutable;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillGeneration>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SkillGenerationResolver<SkillGeneration> one(string $id)
 * @method static SkillGenerationResolver<Option<SkillGeneration>> option(string $id)
 * @method static SkillGenerationResolver<Collection<int, SkillGeneration>> collection(string|iterable ...$ids)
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
}
