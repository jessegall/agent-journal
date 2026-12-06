<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\SkillGenerationResolverMakers;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @implements SubjectResolver<SkillGeneration>
 *
 * @method static SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration> oneById(string $id)
 * @method static SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration> optionalById(string $id)
 * @method static SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration> manyById(string ...$ids)
 * @method static SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<SkillGeneration, SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration>, SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>, SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration>, SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration>> latest()
 * @method static SkillGenerationResolver<SkillGeneration> byId(string $id)
 */
class SkillGenerationResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeById(string $id): self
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
