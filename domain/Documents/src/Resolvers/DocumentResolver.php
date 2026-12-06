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
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Generated\DocumentResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Document>
 *
 * @method static ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> sharedWithCurrentRevision(string $id)
 * @method static ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> sharedAmongWithCurrentRevision(list<string> $ids)
 * @method static ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> cardsAmong(list<string> $ids)
 * @method static ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> revisionsAmong(list<string> $ids)
 * @method static ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> publishedDraft(int $number)
 */
class DocumentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentResolverMakers<T>
     */
    use DocumentResolverMakers;

    /**
     * The published document with this number or id, with its current revision; refused when it is missing or hidden.
     *
     * @return DocumentResolver<Document>
     *
     * @throws DocumentMissing
     */
    public static function published(int|string $reference): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPublished($query, $reference));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     *
     * @throws DocumentMissing
     */
    private static function readPublished(JournalBuilder $query, int|string $reference): Document
    {
        $documents = $query->sharedPublished()->withCurrentRevision();

        if (is_int($reference)) {
            return $documents->where('number', $reference)->firstOr(DocumentMissing::throwing()->numbered($reference));
        }

        return $documents->whereKey($reference)->firstOr(DocumentMissing::throwing()->identified($reference));
    }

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

    /**
     * Whether the document with this id is shared and published.
     *
     * @return DocumentResolver<bool>
     */
    public static function isSharedPublished(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     */
    private static function readIsSharedPublished(JournalBuilder $query, string $id): bool
    {
        return $query->sharedPublished()->whereKey($id)->exists();
    }

    /**
     * The shared and published document with its current revision.
     *
     * @return ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeSharedWithCurrentRevision(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withCurrentRevision()
            ->whereKey($id));
    }

    /**
     * The shared and published documents among these, with their current revisions.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeSharedAmongWithCurrentRevision(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withCurrentRevision()
            ->whereKey($ids));
    }

    /**
     * These documents with their current revision's card.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeCardsAmong(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
    }

    /**
     * These documents with their current revision.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeRevisionsAmong(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
    }

    /**
     * The published document with this number and its draft.
     *
     * @return ScopedRecords<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopePublishedDraft(int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withDraft()
            ->withNumber($number));
    }
}
