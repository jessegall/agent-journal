<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Generated\ReportResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReportResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Report>
 *
 * @method static ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublished(string $id)
 * @method static ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedAmong(list<string> $ids)
 * @method static ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedCardsAmong(list<string> $ids, list<string> $columns)
 * @method static ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedNumbered(list<int> $numbers)
 */
class ReportResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReportResolverMakers<T>
     */
    use ReportResolverMakers;

    /**
     * The published report with this number or id; refused when it is missing or hidden.
     *
     * @return ReportResolver<Report>
     *
     * @throws ReportMissing
     */
    public static function published(int|string $reference): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPublished($query, $reference));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     *
     * @throws ReportMissing
     */
    private static function readPublished(JournalBuilder $query, int|string $reference): Report
    {
        $reports = $query->sharedPublished();

        if (is_int($reference)) {
            return $reports->where('number', $reference)->firstOr(ReportMissing::throwing()->numbered($reference));
        }

        return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
    }

    /**
     * The report with this number or id, locked for closing.
     *
     * @return ReportResolver<Report>
     */
    public static function lockedForClosing(int|string $reference): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForClosing($query, $reference));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readLockedForClosing(JournalBuilder $query, int|string $reference): Report
    {
        $reports = $query->locked();

        if (is_int($reference)) {
            return $reports->numberedInJournal($reference)->firstOr(ReportMissing::throwing()->numbered($reference));
        }

        return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
    }

    /**
     * The report body's stored length in bytes, without loading the body.
     *
     * @return ReportResolver<int>
     */
    public static function bodyBytesOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBodyBytesOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyBytesOf(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
    }

    /**
     * The report with this id when it is shared and published.
     *
     * @return ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublished(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($id));
    }

    /**
     * Whether the report with this id is shared and published.
     *
     * @return ReportResolver<bool>
     */
    public static function isSharedPublished(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readIsSharedPublished(JournalBuilder $query, string $id): bool
    {
        return $query->sharedPublished()->whereKey($id)->exists();
    }

    /**
     * The shared and published reports among these.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedAmong(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids));
    }

    /**
     * The shared and published reports among these, with only the columns their cards show.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $columns
     * @return ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedCardsAmong(array $ids, array $columns): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids)->select($columns));
    }

    /**
     * The shared and published reports with these numbers.
     *
     * @param  list<int>  $numbers
     * @return ScopedRecords<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedNumbered(array $numbers): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->withAnyNumber($numbers));
    }

    /**
     * The report's body.
     *
     * @return ReportResolver<string>
     */
    public static function bodyOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBodyOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyOf(JournalBuilder $query, string $id): string
    {
        return (string) $query->whereKey($id)->value('body');
    }

    /**
     * How many published reports are open.
     *
     * @return ReportResolver<int>
     */
    public static function countOpen(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountOpen($query));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readCountOpen(JournalBuilder $query): int
    {
        return $query->sharedPublished()->inAttention(AttentionStatus::Active)->count();
    }
}
