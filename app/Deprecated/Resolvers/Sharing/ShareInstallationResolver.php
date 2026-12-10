<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Sharing\Models\ShareInstallation;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ShareInstallationResolver<ShareInstallation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShareInstallationResolver<Option<ShareInstallation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
