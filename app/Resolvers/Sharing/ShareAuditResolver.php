<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareAuditResolverMakers;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareAudit records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareAuditResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareAudit>
 *
 * @method static ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit> oneById(string $id)
 * @method static ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit> optionalById(string $id)
 * @method static ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit> manyById(string ...$ids)
 * @method static ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShareAudit, ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>, ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>, ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>, ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>> pageFor(Share $share, string|null $after, int $records)
 * @method static ScopedRecordSelection<ShareAudit, ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>, ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>, ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>, ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>> pastRetention(CarbonImmutable $now, int $most)
 */
class ShareAuditResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareAuditResolverMakers<T>
     */
    use ShareAuditResolverMakers;

    /**
     * One page of the share's audit rows, newest first, starting after the given id; one more row than the page holds is read so the caller knows whether another follows.
     *
     * @return ScopedRecordSelection<ShareAudit, ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>, ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>, ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>, ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>>
     */
    protected static function scopePageFor(Share $share, string|null $after, int $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShare($share)->newestFirst()->olderThanWhenNamed($after)
            ->limit($records + 1));
    }

    /**
     * The audit rows past their retention, oldest first and locked, at most the given number: a public read after 30 days, a step of a share's life 365 days after the share ended. The installation's own rows are kept.
     *
     * @return ScopedRecordSelection<ShareAudit, ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>, ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>, ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>, ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>>
     */
    protected static function scopePastRetention(CarbonImmutable $now, int $most): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pastRetentionAt($now)
            ->oldestFirst()
            ->limit($most));
    }
}
