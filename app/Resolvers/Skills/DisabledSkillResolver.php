<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Skills\Scopes\DisabledSkillResolverScopes;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DisabledSkill>
 */
class DisabledSkillResolver extends ModelResolver
{
    use DisabledSkillResolverScopes;

    /**
     * @return class-string<DisabledSkill>
     */
    public static function modelClass(): string
    {
        return DisabledSkill::class;
    }

    /**
     * The DisabledSkill of the id; a missing one is refused by name.
     *
     * @return DisabledSkillResolver<DisabledSkill>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The DisabledSkill of the id, or none.
     *
     * @return DisabledSkillResolver<Option<DisabledSkill>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every DisabledSkill of the ids, in key order; a missing one is refused by name.
     *
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The DisabledSkill records named of.
     *
     * @return ScopedRecordSelection<DisabledSkill>
     */
    public static function of(SkillKey $key): ScopedRecordSelection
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
