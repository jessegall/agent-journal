<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Profiles\ProfileKey;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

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
    public static function recentFor(ProfileKey $profile, int $limit): self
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
