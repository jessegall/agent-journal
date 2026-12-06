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
 * @implements SubjectResolver<Document>
 *
 * @method static DocumentResolver<Document> & RecordResolver<Document> oneById(string $id)
 * @method static DocumentResolver<Option<Document>> & OptionResolver<Document> optionalById(string $id)
 * @method static DocumentResolver<Collection<int, Document>> & CollectionResolver<Document> manyById(string ...$ids)
 * @method static DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document> pageById(RecordPage $page, string ...$ids)
 * @method static DocumentResolver<Document> published(int|string $reference)
 * @method static DocumentResolver<int> numberFor(string $id)
 * @method static DocumentResolver<Document> forReferenceWithCurrentRevision(int|string $number)
 * @method static DocumentResolver<bool> isSharedPublished(string $id)
 * @method static ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> sharedWithIdAndCurrentRevision(string $id)
 * @method static ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> sharedAmongWithCurrentRevision(list<string> $ids)
 * @method static ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> amongWithRevisionCards(list<string> $ids)
 * @method static ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> amongWithCurrentRevision(list<string> $ids)
 * @method static ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>> publishedNumberedWithDraft(int $number)
 */
class DocumentResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopePublished(int|string $reference): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPublished($query, $reference));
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
    protected static function scopeNumberFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNumberFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     *
     * @throws DocumentMissing
     */
    private static function readNumberFor(JournalBuilder $query, string $id): int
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
    protected static function scopeForReferenceWithCurrentRevision(int|string $number): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForReferenceWithCurrentRevision($query, $number));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     *
     * @throws DocumentMissing
     */
    private static function readForReferenceWithCurrentRevision(JournalBuilder $query, int|string $number): Document
    {
        $query = $query->with('currentRevision');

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
    protected static function scopeIsSharedPublished(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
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
     * @return ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeSharedWithIdAndCurrentRevision(string $id): ScopedRecordSelection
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
     * @return ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeSharedAmongWithCurrentRevision(array $ids): ScopedRecordSelection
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
     * @return ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeAmongWithRevisionCards(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
    }

    /**
     * These documents with their current revision.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopeAmongWithCurrentRevision(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
    }

    /**
     * The published document with this number and its draft.
     *
     * @return ScopedRecordSelection<Document, DocumentResolver<Document> & RecordResolver<Document>, DocumentResolver<Option<Document>> & OptionResolver<Document>, DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>, DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>>
     */
    protected static function scopePublishedNumberedWithDraft(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withDraft()
            ->withNumber($number));
    }
}
