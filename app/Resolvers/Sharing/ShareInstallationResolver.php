<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Models\ShareInstallation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareInstallation>
 *
 * @method ShareInstallationResolver<ShareInstallation> one(string $id)
 * @method ShareInstallationResolver<Option<ShareInstallation>> option(string $id)
 * @method ShareInstallationResolver collection(string ...$ids)
 * @method ShareInstallationResolver paginator(RecordPage $page, string ...$ids)
 * @method ShareInstallationResolver<bool> hasLiveRun()
 *
 * @phpstan-method ShareInstallationResolver<Collection<int, ShareInstallation>> collection(string ...$ids)
 * @phpstan-method ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>> paginator(RecordPage $page, string ...$ids)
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
