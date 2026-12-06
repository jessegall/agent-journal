<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Scripts\Generated\ScriptTestRunResolverMakers;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTestRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ScriptTestRun>
 *
 * @method ScriptTestRunResolver oneById(string $id)
 * @method ScriptTestRunResolver optionalById(string $id)
 * @method ScriptTestRunResolver manyById(string ...$ids)
 * @method ScriptTestRunResolver pageById(RecordPage $page, string ...$ids)
 * @method ScriptTestRunResolver recentFor(ProfileKey $profile, int $limit)
 */
class ScriptTestRunResolver extends ModelResolver implements TargetResolver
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
