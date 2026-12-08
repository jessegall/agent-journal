<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\Scopes\ScriptTestRunResolverScopes;
use Illuminate\Support\Collection;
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
    use ScriptTestRunResolverScopes;

    /**
     * @return class-string<ScriptTestRun>
     */
    public static function modelClass(): string
    {
        return ScriptTestRun::class;
    }

    /**
     * The ScriptTestRun of the id; a missing one is refused by name.
     *
     * @return ScriptTestRunResolver<ScriptTestRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ScriptTestRun of the id, or none.
     *
     * @return ScriptTestRunResolver<Option<ScriptTestRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ScriptTestRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
