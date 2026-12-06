<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillGeneration>
 *
 * @method SkillGenerationResolver one(string $id)
 * @method SkillGenerationResolver option(string $id)
 * @method SkillGenerationResolver collection(string ...$ids)
 * @method SkillGenerationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection latest()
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
