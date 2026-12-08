<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Concerns\ShareInstallationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareInstallationResolverScopes;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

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
    use ShareInstallationResolverIdeSupport;
    use ShareInstallationResolverScopes;

    /**
     * The one installation row, which the migrations insert.
     *
     * @return ScopedRecordSelection<ShareInstallation>
     */
    public static function installation(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named(ShareInstallation::NAME));
    }
}
