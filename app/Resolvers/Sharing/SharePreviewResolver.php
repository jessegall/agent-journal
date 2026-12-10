<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Concerns\SharePreviewResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\SharePreviewResolverScopes;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\ModelResolver;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The SharePreview records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SharePreview>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SharePreviewResolver<SharePreview> one(string $id)
 * @method static SharePreviewResolver<Option<SharePreview>> option(string $id)
 * @method static SharePreviewResolver<Collection<int, SharePreview>> collection(string|iterable ...$ids)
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

    protected static function missing(string $id): Exception
    {
        return SharePreviewRefused::unknown($id);
    }
}
