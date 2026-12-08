<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Scopes\ReportResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Report>
 */
class ReportResolver extends ModelResolver
{
    use ReportResolverScopes;

    /**
     * @return class-string<Report>
     */
    public static function modelClass(): string
    {
        return Report::class;
    }

    /**
     * The Report of the id; a missing one is refused by name.
     *
     * @return ReportResolver<Report>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Report of the id, or none.
     *
     * @return ReportResolver<Option<Report>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Report of the ids, in key order; a missing one is refused by name.
     *
     * @return ReportResolver<Collection<int, Report>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The published report with this number or id; refused when it is missing or hidden.
     *
     * @return ReportResolver<Report>
     *
     * @throws ReportMissing
     */
    public static function published(int|string $reference): self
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

        if (self::isReferenceInteger($reference)) {
            return $reports->where('number', $reference)->firstOr(ReportMissing::throwing()->numbered($reference));
        }

        return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
    }

    /**
     * The report body's stored length in bytes, without loading the body.
     *
     * @return ReportResolver<int>
     */
    public static function bodyBytesFor(string $id): self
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
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedWithId(string $id): ScopedRecordSelection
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
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids));
    }

    /**
     * The shared and published reports among these, with only the columns their cards show.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $columns
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedAmongWithColumns(array $ids, array $columns): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->whereKey($ids)->select($columns));
    }

    /**
     * The shared and published reports with these numbers.
     *
     * @param  list<int>  $numbers
     * @return ScopedRecordSelection<Report>
     */
    public static function sharedPublishedNumbered(array $numbers): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sharedPublished()->withAnyNumber($numbers));
    }

    /**
     * The report's body.
     *
     * @return ReportResolver<string>
     */
    public static function bodyFor(string $id): self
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
    public static function countOpen(): self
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

    /** @phpstan-assert-if-true int $reference */
    private static function isReferenceInteger(int|string $reference): bool
    {
        return is_int($reference);
    }
}
