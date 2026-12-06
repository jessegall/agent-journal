<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillGenerationResolverMakers;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillGeneration>
 *
 * @method static ScopedRecords<SkillGeneration, SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration>, SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>, SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration>, SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration>> latest()
 */
class SkillGenerationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillGenerationResolverMakers<T>
     */
    use SkillGenerationResolverMakers;

    /**
     * The newest generation of any state, for status.
     *
     * @return ScopedRecords<SkillGeneration, SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration>, SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>, SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration>, SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration>>
     */
    protected static function scopeLatest(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * The immutable generation with this id.
     *
     * @return SkillGenerationResolver<SkillGeneration>
     */
    public static function byId(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readById($query, $id));
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    private static function readById(JournalBuilder $query, string $id): SkillGeneration
    {
        return $query->whereKey($id)->firstOrFail();
    }
}
