<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<Report>
 *
 * @method static ReportResolver<Report> & RecordResolver<Report> oneById(string $id)
 * @method static ReportResolver<Option<Report>> & OptionResolver<Report> optionalById(string $id)
 * @method static ReportResolver<Collection<int, Report>> & CollectionResolver<Report> manyById(string ...$ids)
 * @method static ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report> pageById(RecordPage $page, string ...$ids)
 * @method static ReportResolver<Report> published(int|string $reference)
 * @method static ReportResolver<Report> forReference(int|string $reference)
 * @method static ReportResolver<int> bodyBytesFor(string $id)
 * @method static ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedWithId(string $id)
 * @method static ReportResolver<bool> isSharedPublished(string $id)
 * @method static ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedAmong(list<string> $ids)
 * @method static ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedAmongWithColumns(list<string> $ids, list<string> $columns)
 * @method static ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>> sharedPublishedNumbered(list<int> $numbers)
 * @method static ReportResolver<string> bodyFor(string $id)
 * @method static ReportResolver<int> countOpen()
 */
class ReportResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopePublished(int|string $reference): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPublished($query, $reference));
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
    protected static function scopeForReference(int|string $reference): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForReference($query, $reference));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readForReference(JournalBuilder $query, int|string $reference): Report
    {
        $reports = $query;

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
    protected static function scopeBodyBytesFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyBytesFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyBytesFor(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
    }

    /**
     * The report with this id when it is shared and published.
     *
     * @return ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($id));
    }

    /**
     * Whether the report with this id is shared and published.
     *
     * @return ReportResolver<bool>
     */
    protected static function scopeIsSharedPublished(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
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
     * @return ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids));
    }

    /**
     * The shared and published reports among these, with only the columns their cards show.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $columns
     * @return ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedAmongWithColumns(array $ids, array $columns): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids)->select($columns));
    }

    /**
     * The shared and published reports with these numbers.
     *
     * @param  list<int>  $numbers
     * @return ScopedRecordSelection<Report, ReportResolver<Report> & RecordResolver<Report>, ReportResolver<Option<Report>> & OptionResolver<Report>, ReportResolver<Collection<int, Report>> & CollectionResolver<Report>, ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>>
     */
    protected static function scopeSharedPublishedNumbered(array $numbers): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->withAnyNumber($numbers));
    }

    /**
     * The report's body.
     *
     * @return ReportResolver<string>
     */
    protected static function scopeBodyFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readBodyFor(JournalBuilder $query, string $id): string
    {
        return (string) $query->whereKey($id)->value('body');
    }

    /**
     * How many published reports are open.
     *
     * @return ReportResolver<int>
     */
    protected static function scopeCountOpen(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountOpen($query));
    }

    /**
     * @param  JournalBuilder<Report>  $query
     */
    private static function readCountOpen(JournalBuilder $query): int
    {
        return $query->sharedPublished()->inAttention(AttentionStatus::Active)->count();
    }
}
