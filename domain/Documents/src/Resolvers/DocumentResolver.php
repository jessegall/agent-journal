<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Generated\DocumentResolverMakers;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Document>
 */
class DocumentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentResolverMakers<T>
     */
    use DocumentResolverMakers;

    /**
     * The number of the document with this id, such as a search hit or a chat card names it by.
     *
     * @return DocumentResolver<int>
     *
     * @throws DocumentMissing
     */
    public static function numberOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNumberOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     *
     * @throws DocumentMissing
     */
    private static function readNumberOf(JournalBuilder $query, string $id): int
    {
        return $query->whereKey($id)->firstOr(DocumentMissing::throwing()->identified($id))->number;
    }

    /**
     * The document of this number, locked for the transaction: the one lock every writer of a document takes first.
     *
     * @return DocumentResolver<Document>
     *
     * @throws DocumentMissing
     */
    public static function lockedForEditing(int|string $number): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForEditing($query, $number));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     *
     * @throws DocumentMissing
     */
    private static function readLockedForEditing(JournalBuilder $query, int|string $number): Document
    {
        $query = $query->locked()->with('currentRevision');

        if (is_int($number)) {
            return $query->numberedInJournal($number)->firstOr(DocumentMissing::throwing()->numbered($number));
        }

        return $query->whereKey($number)->firstOr(DocumentMissing::throwing()->identified($number));
    }
}
