<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Concerns;

use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProjectExportAttemptResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProjectExportAttemptResolverIdeSupport
{
    /**
     * @return class-string<ProjectExportAttempt>
     */
    public static function modelClass(): string
    {
        return ProjectExportAttempt::class;
    }

    /**
     * The ProjectExportAttempt of the id; a missing one is refused by name.
     *
     * @return ProjectExportAttemptResolver<ProjectExportAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectExportAttempt of the id, or none.
     *
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectExportAttempt of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
