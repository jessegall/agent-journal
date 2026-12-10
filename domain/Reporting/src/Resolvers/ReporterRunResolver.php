<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReporterRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReporterRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ReporterRunResolver<T> byId(string $id)
 * @method ReporterRunResolver<T> byIds(list<string> $ids)
 * @method ReporterRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ReporterRunResolver<T> ignoringMissing()
 * @method ReporterRunResolver<T> ofReporter(ActorReference $reporter)
 * @method ReporterRunResolver<T> running()
 * @method ReporterRunResolver<T> filed()
 * @method ReporterRunResolver<T> startedSince(CarbonImmutable $moment)
 * @method ReporterRunResolver<T> newestWindowFirst()
 * @method ReporterRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ReporterRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ReporterRunResolver<T> oldestFirst()
 * @method ReporterRunResolver<T> newestFirst()
 * @method ReporterRunResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ReporterRunResolver extends ModelResolver
{
    /**
     * @return class-string<ReporterRun>
     */
    public static function modelClass(): string
    {
        return ReporterRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ReporterRunResolver<ReporterRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ReporterRunResolver<Option<ReporterRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ReporterRunResolver<Collection<int, ReporterRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
