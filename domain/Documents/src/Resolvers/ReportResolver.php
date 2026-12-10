<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * @method ReportResolver<T> byId(string $id)
 * @method ReportResolver<T> byIds(list<string> $ids)
 * @method ReportResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ReportResolver<T> ignoringMissing()
 * @method ReportResolver<T> filedShareCards(string|list<string> ...$ids)
 * @method ReportResolver<T> openForCaller()
 * @method ReportResolver<T> sharedPublished()
 * @method ReportResolver<T> withAnyNumber(array<array-key, int>|Builder<covariant Model>|Closure $numbers)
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
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ReportResolver<Report>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ReportResolver<Option<Report>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ReportResolver<Collection<int, Report>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ReportResolver<LengthAwarePaginator<int, Report>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
