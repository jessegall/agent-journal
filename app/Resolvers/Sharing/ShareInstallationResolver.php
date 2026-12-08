<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Scopes\ShareInstallationResolverScopes;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareInstallation>
 */
class ShareInstallationResolver extends ModelResolver
{
    use ShareInstallationResolverScopes;

    /**
     * @return class-string<ShareInstallation>
     */
    public static function modelClass(): string
    {
        return ShareInstallation::class;
    }

    /**
     * The ShareInstallation of the id; a missing one is refused by name.
     *
     * @return ShareInstallationResolver<ShareInstallation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareInstallation of the id, or none.
     *
     * @return ShareInstallationResolver<Option<ShareInstallation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareInstallation of the ids, in key order; a missing one is refused by name.
     *
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The one installation row, which the migrations insert.
     *
     * @return ScopedRecordSelection<ShareInstallation>
     */
    public static function installation(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named(ShareInstallation::NAME));
    }

    /**
     * Whether a sharing supervisor holds the gateways now: its lease was renewed within the last 90 seconds.
     *
     * @return ShareInstallationResolver<bool>
     */
    public static function hasLiveRun(): self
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
