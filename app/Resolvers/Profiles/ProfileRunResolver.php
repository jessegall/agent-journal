<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileRunResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileRun>
 */
class ProfileRunResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileRunResolverMakers<T>
     */
    use ProfileRunResolverMakers;

    /**
     * The profile run with this id, locked for its next step.
     *
     * @return ProfileRunResolver<ProfileRun>
     */
    public static function lockedForStep(string $runId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForStep($query, $runId));
    }

    /**
     * @param  JournalBuilder<ProfileRun>  $query
     */
    private static function readLockedForStep(JournalBuilder $query, string $runId): ProfileRun
    {
        return $query->locked()->acrossActors()->whereKey($runId)->firstOrFail();
    }
}
