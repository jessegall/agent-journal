<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptTestRun;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTestRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ScriptTestRunResolver<T> byId(string $id)
 * @method ScriptTestRunResolver<T> byIds(list<string> $ids)
 * @method ScriptTestRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptTestRunResolver<T> ignoringMissing()
 * @method ScriptTestRunResolver<T> newestFirst()
 * @method ScriptTestRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptTestRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptTestRunResolver<T> oldestFirst()
 * @method ScriptTestRunResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ScriptTestRunResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptTestRun>
     */
    public static function modelClass(): string
    {
        return ScriptTestRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ScriptTestRunResolver<ScriptTestRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ScriptTestRunResolver<Option<ScriptTestRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The source's newest script test runs with their steps.
     *
     * @return ScriptTestRunResolver<list<ScriptTestRun>>
     */
    public static function recentFor(string $key, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRecentFor($query, $key, $limit));
    }

    /**
     * The source's newest script test run with the count of its failed steps, and none of its steps.
     *
     * @return ScriptTestRunResolver<Option<ScriptTestRun>>
     */
    public static function newestFor(string $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNewestFor($query, $key));
    }

    /**
     * @param  JournalBuilder<ScriptTestRun>  $query
     * @return list<ScriptTestRun>
     */
    private static function readRecentFor(JournalBuilder $query, string $key, int $limit): array
    {
        $runs = $query->with('steps')->ofSource($key)->newestFirst()->limit($limit)->get();

        return array_values($runs->all());
    }

    /**
     * @param  JournalBuilder<ScriptTestRun>  $query
     * @return Option<ScriptTestRun>
     */
    private static function readNewestFor(JournalBuilder $query, string $key): Option
    {
        return Option::fromValue($query->withFailedStepCount()->ofSource($key)->newestFirst()->first());
    }
}
