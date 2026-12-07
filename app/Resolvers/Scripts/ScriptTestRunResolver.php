<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Profiles\ProfileKey;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @method ScriptTestRunResolver<ScriptTestRun> one(string $id)
 * @method ScriptTestRunResolver<Option<ScriptTestRun>> option(string $id)
 * @method ScriptTestRunResolver collection(string ...$ids)
 * @method ScriptTestRunResolver paginator(RecordPage $page, string ...$ids)
 * @method ScriptTestRunResolver<list<ScriptTestRunResource>> recentFor(ProfileKey $profile, int $limit)
 *
 * @phpstan-method ScriptTestRunResolver<Collection<int, ScriptTestRun>> collection(string ...$ids)
 * @phpstan-method ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>> paginator(RecordPage $page, string ...$ids)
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
