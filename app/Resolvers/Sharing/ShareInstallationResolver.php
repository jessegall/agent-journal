<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareInstallationResolverMakers;
use App\Sharing\Models\ShareInstallation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareInstallationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShareInstallation>
 */
class ShareInstallationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShareInstallationResolverMakers<T>
     */
    use ShareInstallationResolverMakers;

    /**
     * Whether a sharing supervisor holds the gateways now: its lease was renewed within the last 90 seconds.
     *
     * @return ShareInstallationResolver<bool>
     */
    public static function hasLiveRun(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasLiveRun($query));
    }

    /**
     * @param  JournalBuilder<ShareInstallation>  $query
     */
    private static function readHasLiveRun(JournalBuilder $query): bool
    {
        return $query->named(ShareInstallation::NAME)->leasedNow()->exists();
    }
}
