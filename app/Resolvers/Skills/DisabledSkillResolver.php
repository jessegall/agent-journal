<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\DisabledSkillResolverMakers;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<DisabledSkill>
 *
 * @method static DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill> oneById(string $id)
 * @method static DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill> optionalById(string $id)
 * @method static DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill> manyById(string ...$ids)
 * @method static DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<DisabledSkill, DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>, DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>, DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>, DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>> of(SkillKey $key)
 * @method static DisabledSkillResolver<list<string>> keys()
 */
class DisabledSkillResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use DisabledSkillResolverMakers<T>
     */
    use DisabledSkillResolverMakers;

    /**
     * The DisabledSkill records named of.
     *
     * @return ScopedRecordSelection<DisabledSkill, DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>, DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>, DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>, DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>>
     */
    protected static function scopeOf(SkillKey $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSkill($key->key));
    }

    /**
     * The keys of every switched-off skill.
     *
     * @return DisabledSkillResolver<list<string>>
     */
    protected static function scopeKeys(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readKeys($query));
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
