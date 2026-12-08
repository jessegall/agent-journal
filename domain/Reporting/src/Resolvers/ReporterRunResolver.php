<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\Scopes\ReporterRunResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReporterRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReporterRun>
 */
class ReporterRunResolver extends ModelResolver
{
    use ReporterRunResolverScopes;

    /**
     * @return class-string<ReporterRun>
     */
    public static function modelClass(): string
    {
        return ReporterRun::class;
    }

    /**
     * The ReporterRun of the id; a missing one is refused by name.
     *
     * @return ReporterRunResolver<ReporterRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ReporterRun of the id, or none.
     *
     * @return ReporterRunResolver<Option<ReporterRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ReporterRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ReporterRunResolver<Collection<int, ReporterRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
