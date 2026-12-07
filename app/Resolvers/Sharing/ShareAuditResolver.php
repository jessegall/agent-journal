<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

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
    /**
     * @return class-string<ShareAudit>
     */
    public static function modelClass(): string
    {
        return ShareAudit::class;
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
