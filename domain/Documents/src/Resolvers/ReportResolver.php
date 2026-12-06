<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Generated\ReportResolverMakers;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReportResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Report>
 */
class ReportResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReportResolverMakers<T>
     */
    use ReportResolverMakers;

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
}
