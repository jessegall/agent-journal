<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\SkillRefreshRequestResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillRefreshRequestResolverScopes;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRefreshRequest>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SkillRefreshRequestResolver<SkillRefreshRequest> one(string $id)
 * @method static SkillRefreshRequestResolver<Option<SkillRefreshRequest>> option(string $id)
 * @method static SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>> collection(string|iterable ...$ids)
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
}
