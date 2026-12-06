<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Models\ShareInstallation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareInstallation>
 *
 * @method ShareInstallationResolver one(string $id)
 * @method ShareInstallationResolver option(string $id)
 * @method ShareInstallationResolver collection(string ...$ids)
 * @method ShareInstallationResolver paginator(RecordPage $page, string ...$ids)
 * @method ShareInstallationResolver hasLiveRun()
 */
class ShareInstallationResolver extends ModelResolver
{
    /**
     * @return class-string<ShareInstallation>
     */
    public static function modelClass(): string
    {
        return ShareInstallation::class;
    }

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
