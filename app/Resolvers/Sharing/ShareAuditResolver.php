<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Scopes\ShareAuditResolverScopes;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareAudit records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareAudit>
 */
class ShareAuditResolver extends ModelResolver
{
    use ShareAuditResolverScopes;

    /**
     * @return class-string<ShareAudit>
     */
    public static function modelClass(): string
    {
        return ShareAudit::class;
    }

    /**
     * The ShareAudit of the id; a missing one is refused by name.
     *
     * @return ShareAuditResolver<ShareAudit>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareAudit of the id, or none.
     *
     * @return ShareAuditResolver<Option<ShareAudit>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareAudit of the ids, in key order; a missing one is refused by name.
     *
     * @return ShareAuditResolver<Collection<int, ShareAudit>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the share's audit rows, newest first, starting after the given id; one more row than the page holds is read so the caller knows whether another follows.
     *
     * @return ScopedRecordSelection<ShareAudit>
     */
    public static function pageFor(Share $share, string|null $after, int $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShare($share)->newestFirst()->olderThanWhenNamed($after)
            ->limit($records + 1));
    }
}
