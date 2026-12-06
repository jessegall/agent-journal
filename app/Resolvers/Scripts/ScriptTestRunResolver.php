<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Scripts\Generated\ScriptTestRunResolverMakers;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTestRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ScriptTestRun>
 *
 * @method static ScriptTestRunResolver<ScriptTestRun> & RecordResolver<ScriptTestRun> oneById(string $id)
 * @method static ScriptTestRunResolver<Option<ScriptTestRun>> & OptionResolver<ScriptTestRun> optionalById(string $id)
 * @method static ScriptTestRunResolver<Collection<int, ScriptTestRun>> & CollectionResolver<ScriptTestRun> manyById(string ...$ids)
 * @method static ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>> & PaginatorResolver<ScriptTestRun> pageById(RecordPage $page, string ...$ids)
 * @method static ScriptTestRunResolver<list<ScriptTestRunResource>> recentFor(ProfileKey $profile, int $limit)
 */
class ScriptTestRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ScriptTestRunResolverMakers<T>
     */
    use ScriptTestRunResolverMakers;

    /**
     * The profile's newest script test runs with their steps.
     *
     * @return ScriptTestRunResolver<list<ScriptTestRunResource>>
     */
    protected static function scopeRecentFor(ProfileKey $profile, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readRecentFor($query, $profile, $limit));
    }

    /**
     * @param  JournalBuilder<ScriptTestRun>  $query
     * @return list<ScriptTestRunResource>
     */
    private static function readRecentFor(JournalBuilder $query, ProfileKey $profile, int $limit): array
    {
        $runs = $query->with('steps')->ofProfile($profile)->newestFirst()->limit($limit)->get();

        return array_values($runs->map(fn (ScriptTestRun $run) => $run->asResource())->all());
    }
}
