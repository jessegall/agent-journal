<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\Skill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Skill>
 *
 * @method SkillResolver one(string $id)
 * @method SkillResolver option(string $id)
 * @method SkillResolver collection(string ...$ids)
 * @method SkillResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection activeIn(string $environment, int $limit)
 * @method ScopedRecordSelection numbered(int $number)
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
     * Every unretired skill visible in the environment, by key.
     *
     * @return ScopedRecordSelection<Skill>
     */
    protected static function scopeActiveIn(string $environment, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->visibleIn($environment)
            ->unretired()
            ->inKeyOrder()
            ->limit($limit));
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
