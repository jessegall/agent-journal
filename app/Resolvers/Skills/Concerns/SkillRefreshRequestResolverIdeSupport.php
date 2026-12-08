<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Concerns;

use App\Resolvers\Skills\SkillRefreshRequestResolver;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SkillRefreshRequestResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SkillRefreshRequestResolverIdeSupport
{
    /**
     * @return class-string<SkillRefreshRequest>
     */
    public static function modelClass(): string
    {
        return SkillRefreshRequest::class;
    }

    /**
     * The SkillRefreshRequest of the id; a missing one is refused by name.
     *
     * @return SkillRefreshRequestResolver<SkillRefreshRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SkillRefreshRequest of the id, or none.
     *
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SkillRefreshRequest of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
