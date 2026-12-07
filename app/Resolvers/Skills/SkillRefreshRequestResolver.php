<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\SkillRefreshRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @method SkillRefreshRequestResolver<SkillRefreshRequest> one(string $id)
 * @method SkillRefreshRequestResolver<Option<SkillRefreshRequest>> option(string $id)
 * @method SkillRefreshRequestResolver collection(string ...$ids)
 * @method SkillRefreshRequestResolver paginator(RecordPage $page, string ...$ids)
 * @method SkillRefreshRequestResolver<bool> hasPending()
 *
 * @phpstan-method SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>> collection(string ...$ids)
 * @phpstan-method SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>> paginator(RecordPage $page, string ...$ids)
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
