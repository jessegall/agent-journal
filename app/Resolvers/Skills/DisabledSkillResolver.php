<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
use App\Support\Eloquent\JournalBuilder;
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
 * @extends ModelResolver<T, DisabledSkill>
 *
 * @method DisabledSkillResolver<DisabledSkill> one(string $id)
 * @method DisabledSkillResolver<Option<DisabledSkill>> option(string $id)
 * @method DisabledSkillResolver collection(string ...$ids)
 * @method DisabledSkillResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection of(SkillKey $key)
 * @method DisabledSkillResolver<list<string>> keys()
 *
 * @phpstan-method DisabledSkillResolver<Collection<int, DisabledSkill>> collection(string ...$ids)
 * @phpstan-method DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> paginator(RecordPage $page, string ...$ids)
 */
class DisabledSkillResolver extends ModelResolver
{
    /**
     * @return class-string<DisabledSkill>
     */
    public static function modelClass(): string
    {
        return DisabledSkill::class;
    }

    /**
     * The DisabledSkill records named of.
     *
     * @return ScopedRecordSelection<DisabledSkill>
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
