<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\SkillRefreshRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRefreshRequest>
 *
 * @method SkillRefreshRequestResolver one(string $id)
 * @method SkillRefreshRequestResolver option(string $id)
 * @method SkillRefreshRequestResolver collection(string ...$ids)
 * @method SkillRefreshRequestResolver paginator(RecordPage $page, string ...$ids)
 * @method SkillRefreshRequestResolver hasPending()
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
