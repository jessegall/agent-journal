<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Sharing\Exceptions\SharePreviewRefused;
use App\Deprecated\Sharing\Models\SharePreview;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SharePreview records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SharePreview>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SharePreviewResolver<T> byId(string $id)
 * @method SharePreviewResolver<T> byIds(list<string> $ids)
 * @method SharePreviewResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SharePreviewResolver<T> ignoringMissing()
 * @method SharePreviewResolver<T> oldestFirst()
 * @method SharePreviewResolver<T> newestFirst()
 * @method SharePreviewResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SharePreviewResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SharePreviewResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SharePreviewResolver<T> ofShareGatewayConfiguration(string $shareGatewayConfigurationId)
 *
 * @deprecated
 */
class SharePreviewResolver extends ModelResolver
{
    /**
     * @return class-string<SharePreview>
     */
    public static function modelClass(): string
    {
        return SharePreview::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SharePreviewResolver<SharePreview>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SharePreviewResolver<Collection<int, SharePreview>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SharePreviewResolver<LengthAwarePaginator<int, SharePreview>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The owner's newest preview of the root that is neither used nor expired, if there is one.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    public static function openFor(string $ownerUserId, RecordIdentity $root): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenFor($query, $ownerUserId, $root));
    }

    /**
     * @param  JournalBuilder<SharePreview>  $query
     * @return Option<SharePreview>
     */
    private static function readOpenFor(JournalBuilder $query, string $ownerUserId, RecordIdentity $root): Option
    {
        $sharePreview = $query->ownedBy($ownerUserId)->ofRoot($root)->stillOpen()->newestFirst()->first();

        return Option::fromValue(
            $sharePreview,
        );
    }

    /**
     * The refusal of an id no SharePreview has.
     */
    protected static function missing(string $id): Exception
    {
        return SharePreviewRefused::unknown($id);
    }
}
