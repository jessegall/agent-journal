<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareAudit records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareAudit>
 *
 * @method ShareAuditResolver one(string $id)
 * @method ShareAuditResolver option(string $id)
 * @method ShareAuditResolver collection(string ...$ids)
 * @method ShareAuditResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageFor(Share $share, string|null $after, int $records)
 * @method ScopedRecordSelection pastRetention(CarbonImmutable $now, int $most)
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
    protected static function scopePageFor(Share $share, string|null $after, int $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShare($share)->newestFirst()->olderThanWhenNamed($after)
            ->limit($records + 1));
    }

    /**
     * The audit rows past their retention, oldest first and locked, at most the given number: a public read after 30 days, a step of a share's life 365 days after the share ended. The installation's own rows are kept.
     *
     * @return ScopedRecordSelection<ShareAudit>
     */
    protected static function scopePastRetention(CarbonImmutable $now, int $most): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pastRetentionAt($now)
            ->oldestFirst()
            ->limit($most));
    }
}
