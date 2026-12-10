<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Report>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method static ReportResolver<Report> one(string $id)
 * @method static ReportResolver<Option<Report>> option(string $id)
 * @method static ReportResolver<Collection<int, Report>> collection(string|iterable<mixed> ...$ids)
 * @method ReportResolver<T> byId(string $id)
 * @method ReportResolver<T> byIds(list<string> $ids)
 * @method ReportResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ReportResolver<T> ignoringMissing()
 * @method ReportResolver<T> filedShareCards(string|list<string> ...$ids)
 * @method ReportResolver<T> openForCaller()
 * @method ReportResolver<T> sharedPublished()
 * @method ReportResolver<T> withAnyNumber(Builder|Closure|array $numbers)
 * @method ReportResolver<T> changedBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method ReportResolver<T> numberedInJournal(int $number)
 * @method ReportResolver<T> withReference(string|int $reference)
 * @method ReportResolver<T> oldestFirst()
 * @method ReportResolver<T> newestFirst()
 * @method ReportResolver<T> acrossProjects()
 * @method ReportResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ReportResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ReportResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ReportResolver<T> ofNumberGroup(string $numberGroupId)
 * @method ReportResolver<T> ofProject(string $projectId)
 */
class ReportResolver extends ModelResolver
{
    /**
     * @return class-string<Report>
     */
    public static function modelClass(): string
    {
        return Report::class;
    }
}
