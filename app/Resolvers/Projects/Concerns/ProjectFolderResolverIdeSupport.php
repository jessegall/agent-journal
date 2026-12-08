<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Concerns;

use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProjectFolderResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProjectFolderResolverIdeSupport
{
    /**
     * @return class-string<ProjectFolder>
     */
    public static function modelClass(): string
    {
        return ProjectFolder::class;
    }

    /**
     * The ProjectFolder of the id; a missing one is refused by name.
     *
     * @return ProjectFolderResolver<ProjectFolder>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectFolder of the id, or none.
     *
     * @return ProjectFolderResolver<Option<ProjectFolder>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectFolder of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
