<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Dtos\SkillKey;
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
 * @method SkillResolver isKeyTaken(SkillKey $key)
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
     * Whether a skill already has this key.
     *
     * @return SkillResolver<bool>
     */
    protected static function scopeIsKeyTaken(SkillKey $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsKeyTaken($query, $key));
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private static function readIsKeyTaken(JournalBuilder $query, SkillKey $key): bool
    {
        return $query->withKey($key)->exists();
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
