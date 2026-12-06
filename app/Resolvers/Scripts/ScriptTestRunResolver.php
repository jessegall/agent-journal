<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Scripts\Generated\ScriptTestRunResolverMakers;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The ScriptTestRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTestRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ScriptTestRun>
 */
class ScriptTestRunResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function recentOf(ProfileKey $profile, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readRecentOf($query, $profile, $limit));
    }

    /**
     * @param  JournalBuilder<ScriptTestRun>  $query
     * @return list<ScriptTestRunResource>
     */
    private static function readRecentOf(JournalBuilder $query, ProfileKey $profile, int $limit): array
    {
        $runs = $query->with('steps')->ofProfile($profile)->newestFirst()->limit($limit)->get();

        return array_values($runs->map(fn (ScriptTestRun $run) => $run->asResource())->all());
    }
}
