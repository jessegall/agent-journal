<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillGeneration>
 *
 * @method SkillGenerationResolver<SkillGeneration> one(string $id)
 * @method SkillGenerationResolver<Option<SkillGeneration>> option(string $id)
 * @method SkillGenerationResolver collection(string ...$ids)
 * @method SkillGenerationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection latest()
 *
 * @phpstan-method SkillGenerationResolver<Collection<int, SkillGeneration>> collection(string ...$ids)
 * @phpstan-method SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> paginator(RecordPage $page, string ...$ids)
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

    /**
     * The newest generation of any state, for status.
     *
     * @return ScopedRecordSelection<SkillGeneration>
     */
    protected static function scopeLatest(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
