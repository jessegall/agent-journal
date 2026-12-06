<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\DisabledSkillResolverMakers;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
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
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<DisabledSkill>
 *
 * @method static ScopedRecords<DisabledSkill, DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>, DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>, DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>, DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>> of(SkillKey $key)
 */
class DisabledSkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DisabledSkillResolverMakers<T>
     */
    use DisabledSkillResolverMakers;

    /**
     * The DisabledSkill records named of.
     *
     * @return ScopedRecords<DisabledSkill, DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>, DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>, DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>, DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>>
     */
    protected static function scopeOf(SkillKey $key): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSkill($key->key));
    }

    /**
     * The keys of every switched-off skill.
     *
     * @return DisabledSkillResolver<list<string>>
     */
    public static function keys(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readKeys($query));
    }

    /**
     * @param  JournalBuilder<DisabledSkill>  $query
     * @return list<string>
     */
    private static function readKeys(JournalBuilder $query): array
    {
        return array_values($query->limit(1000)->pluck('skill_key')->all());
    }
}
