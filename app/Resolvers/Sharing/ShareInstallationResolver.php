<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareInstallationResolverMakers;
use App\Sharing\Models\ShareInstallation;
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
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareInstallationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareInstallation>
 *
 * @method static ShareInstallationResolver<ShareInstallation> & RecordResolver<ShareInstallation> oneById(string $id)
 * @method static ShareInstallationResolver<Option<ShareInstallation>> & OptionResolver<ShareInstallation> optionalById(string $id)
 * @method static ShareInstallationResolver<Collection<int, ShareInstallation>> & CollectionResolver<ShareInstallation> manyById(string ...$ids)
 * @method static ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>> & PaginatorResolver<ShareInstallation> pageById(RecordPage $page, string ...$ids)
 * @method static ShareInstallationResolver<bool> hasLiveRun()
 */
class ShareInstallationResolver extends ModelResolver implements SubjectResolver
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
