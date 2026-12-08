<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ReportResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ReportResolverIdeSupport
{
    /**
     * @return class-string<Report>
     */
    public static function modelClass(): string
    {
        return Report::class;
    }

    /**
     * The Report of the id; a missing one is refused by name.
     *
     * @return ReportResolver<Report>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Report of the id, or none.
     *
     * @return ReportResolver<Option<Report>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Report of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ReportResolver<Collection<int, Report>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
