<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillResolverMakers;
use App\Skills\Data\SkillRecipient;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\Skill;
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
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Skill>
 *
 * @method static ScopedRecords<Skill, SkillResolver<Skill> & RecordResolver<Skill>, SkillResolver<Option<Skill>> & OptionResolver<Skill>, SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>, SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>> activeIn(string $environment, int $limit)
 * @method static ScopedRecords<Skill, SkillResolver<Skill> & RecordResolver<Skill>, SkillResolver<Option<Skill>> & OptionResolver<Skill>, SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>, SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>> numbered(int $number)
 */
class SkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillResolverMakers<T>
     */
    use SkillResolverMakers;

    /**
     * Every unretired skill visible in the environment, by key.
     *
     * @return ScopedRecords<Skill, SkillResolver<Skill> & RecordResolver<Skill>, SkillResolver<Option<Skill>> & OptionResolver<Skill>, SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>, SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>>
     */
    protected static function scopeActiveIn(string $environment, int $limit): ScopedRecords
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
    public static function isKeyTaken(SkillKey $key): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsKeyTaken($query, $key));
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private static function readIsKeyTaken(JournalBuilder $query, SkillKey $key): bool
    {
        return $query->withKey($key)->exists();
    }

    /**
     * The skill with this id visible in the skills' own environment, locked until the transaction ends.
     *
     * @return SkillResolver<Skill>
     */
    public static function lockedVisible(string $skillId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedVisible($query, $skillId));
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private static function readLockedVisible(JournalBuilder $query, string $skillId): Skill
    {
        return $query->locked()
            ->visibleIn(SkillRecipient::ENVIRONMENT)
            ->whereKey($skillId)
            ->firstOrFail();
    }

    /**
     * The skill with this journal number.
     *
     * @return ScopedRecords<Skill, SkillResolver<Skill> & RecordResolver<Skill>, SkillResolver<Option<Skill>> & OptionResolver<Skill>, SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>, SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>>
     */
    protected static function scopeNumbered(int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
