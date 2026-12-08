<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Concerns;

use App\Resolvers\Skills\SkillGenerationResolver;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SkillGenerationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SkillGenerationResolverIdeSupport
{
    /**
     * @return class-string<SkillGeneration>
     */
    public static function modelClass(): string
    {
        return SkillGeneration::class;
    }

    /**
     * The SkillGeneration of the id; a missing one is refused by name.
     *
     * @return SkillGenerationResolver<SkillGeneration>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SkillGeneration of the id, or none.
     *
     * @return SkillGenerationResolver<Option<SkillGeneration>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SkillGeneration of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SkillGenerationResolver<Collection<int, SkillGeneration>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
