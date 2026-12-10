<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;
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
 * @method static ReporterRunResolver<ReporterRun> one(string $id)
 * @method static ReporterRunResolver<Option<ReporterRun>> option(string $id)
 * @method static ReporterRunResolver<Collection<int, ReporterRun>> collection(string|iterable<mixed> ...$ids)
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
}
