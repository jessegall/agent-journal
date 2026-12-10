<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\Concerns\ScriptTestRunResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptTestRunResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTestRun>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ScriptTestRunResolver<ScriptTestRun> one(string $id)
 * @method static ScriptTestRunResolver<Option<ScriptTestRun>> option(string $id)
 * @method static ScriptTestRunResolver<Collection<int, ScriptTestRun>> collection(string|iterable ...$ids)
 * @method ScriptTestRunResolver<T> byId(string $id)
 * @method ScriptTestRunResolver<T> byIds(list<string> $ids)
 * @method ScriptTestRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptTestRunResolver<T> ignoringMissing()
 * @method ScriptTestRunResolver<T> newestFirst()
 * @method ScriptTestRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptTestRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptTestRunResolver<T> oldestFirst()
 * @method ScriptTestRunResolver<T> updatedSince(CarbonImmutable $moment)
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
     * The source's newest script test runs with their steps.
     *
     * @return ScriptTestRunResolver<list<ScriptTestRun>>
     */
    public static function recentFor(string $key, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRecentFor($query, $key, $limit));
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
}
