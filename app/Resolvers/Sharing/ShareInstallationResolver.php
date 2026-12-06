<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Sharing\Generated\ShareInstallationResolverMakers;
use App\Sharing\Models\ShareInstallation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareInstallationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ShareInstallation>
 *
 * @method ShareInstallationResolver oneById(string $id)
 * @method ShareInstallationResolver optionalById(string $id)
 * @method ShareInstallationResolver manyById(string ...$ids)
 * @method ShareInstallationResolver pageById(RecordPage $page, string ...$ids)
 * @method ShareInstallationResolver hasLiveRun()
 */
class ShareInstallationResolver extends ModelResolver implements TargetResolver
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
    protected static function scopeHasLiveRun(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasLiveRun($query));
    }

    /**
     * @param  JournalBuilder<ShareInstallation>  $query
     */
    private static function readHasLiveRun(JournalBuilder $query): bool
    {
        return $query->named(ShareInstallation::NAME)->leasedNow()->exists();
    }
}
