<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Projects\Scopes\ProjectWorktreeResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectWorktree records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectWorktree>
 */
class ProjectWorktreeResolver extends ModelResolver
{
    use ProjectWorktreeResolverScopes;

    /**
     * @return class-string<ProjectWorktree>
     */
    public static function modelClass(): string
    {
        return ProjectWorktree::class;
    }

    /**
     * The ProjectWorktree of the id; a missing one is refused by name.
     *
     * @return ProjectWorktreeResolver<ProjectWorktree>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectWorktree of the id, or none.
     *
     * @return ProjectWorktreeResolver<Option<ProjectWorktree>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectWorktree of the ids, in key order; a missing one is refused by name.
     *
     * @return ProjectWorktreeResolver<Collection<int, ProjectWorktree>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The most worktrees one page of the Projects page shows.
     */
}
