<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Skills\Generated\SkillRefreshRequestResolverMakers;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<SkillRefreshRequest>
 *
 * @method SkillRefreshRequestResolver oneById(string $id)
 * @method SkillRefreshRequestResolver optionalById(string $id)
 * @method SkillRefreshRequestResolver manyById(string ...$ids)
 * @method SkillRefreshRequestResolver pageById(RecordPage $page, string ...$ids)
 * @method SkillRefreshRequestResolver hasPending()
 */
class SkillRefreshRequestResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use SkillRefreshRequestResolverMakers<T>
     */
    use SkillRefreshRequestResolverMakers;

    /**
     * Whether a skill refresh waits.
     *
     * @return SkillRefreshRequestResolver<bool>
     */
    protected static function scopeHasPending(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasPending($query));
    }

    /**
     * @param  JournalBuilder<SkillRefreshRequest>  $query
     */
    private static function readHasPending(JournalBuilder $query): bool
    {
        return $query->pending()->exists();
    }
}
