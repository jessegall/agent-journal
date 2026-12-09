<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\Concerns\ScriptTestRunResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptTestRunResolverScopes;
use PhpOption\Option;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTestRun>
 */
class ScriptTestRunResolver extends ModelResolver
{
    use ScriptTestRunResolverIdeSupport;
    use ScriptTestRunResolverScopes;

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
