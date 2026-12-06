<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\SkillRefreshRequestResolverMakers;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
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
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SkillRefreshRequest>
 *
 * @method static SkillRefreshRequestResolver<SkillRefreshRequest> & RecordResolver<SkillRefreshRequest> oneById(string $id)
 * @method static SkillRefreshRequestResolver<Option<SkillRefreshRequest>> & OptionResolver<SkillRefreshRequest> optionalById(string $id)
 * @method static SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>> & CollectionResolver<SkillRefreshRequest> manyById(string ...$ids)
 * @method static SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>> & PaginatorResolver<SkillRefreshRequest> pageById(RecordPage $page, string ...$ids)
 * @method static SkillRefreshRequestResolver<bool> hasPending()
 */
class SkillRefreshRequestResolver extends ModelResolver implements SubjectResolver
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
