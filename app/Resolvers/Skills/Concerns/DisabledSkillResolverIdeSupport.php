<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Concerns;

use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of DisabledSkillResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait DisabledSkillResolverIdeSupport
{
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
