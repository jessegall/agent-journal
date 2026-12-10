<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Sharing\Concerns\ShareInstallationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareInstallationResolverScopes;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareInstallation>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ShareInstallationResolver<ShareInstallation> one(string $id)
 * @method static ShareInstallationResolver<Option<ShareInstallation>> option(string $id)
 * @method static ShareInstallationResolver<Collection<int, ShareInstallation>> collection(string|iterable ...$ids)
 * @method ShareInstallationResolver<T> byId(string $id)
 * @method ShareInstallationResolver<T> byIds(list<string> $ids)
 * @method ShareInstallationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShareInstallationResolver<T> ignoringMissing()
 * @method ShareInstallationResolver<T> liveRun()
 * @method ShareInstallationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShareInstallationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShareInstallationResolver<T> oldestFirst()
 * @method ShareInstallationResolver<T> newestFirst()
 * @method ShareInstallationResolver<T> updatedSince(CarbonImmutable $moment)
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
}
