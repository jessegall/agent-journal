<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\Skill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Skill>
 *
 * @method SkillResolver<Skill> one(string $id)
 * @method SkillResolver<Option<Skill>> option(string $id)
 * @method SkillResolver collection(string ...$ids)
 * @method SkillResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection numbered(int $number)
 *
 * @phpstan-method SkillResolver<Collection<int, Skill>> collection(string ...$ids)
 * @phpstan-method SkillResolver<LengthAwarePaginator<int, Skill>> paginator(RecordPage $page, string ...$ids)
 */
class SkillResolver extends ModelResolver
{
    /**
     * @return class-string<Skill>
     */
    public static function modelClass(): string
    {
        return Skill::class;
    }

    /**
     * The skill with this journal number.
     *
     * @return ScopedRecordSelection<Skill>
     */
    protected static function scopeNumbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
