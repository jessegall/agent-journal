<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Concerns;

use App\Resolvers\Skills\SkillRequestResolver;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SkillRequestResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SkillRequestResolverIdeSupport
{
    /**
     * @return class-string<SkillRequest>
     */
    public static function modelClass(): string
    {
        return SkillRequest::class;
    }

    /**
     * The SkillRequest of the id; a missing one is refused by name.
     *
     * @return SkillRequestResolver<SkillRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SkillRequest of the id, or none.
     *
     * @return SkillRequestResolver<Option<SkillRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SkillRequest of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SkillRequestResolver<Collection<int, SkillRequest>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
