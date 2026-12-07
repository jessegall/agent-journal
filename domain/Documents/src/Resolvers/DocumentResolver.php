<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 *
 * @method DocumentResolver<Document> one(string $id)
 * @method DocumentResolver<Option<Document>> option(string $id)
 * @method DocumentResolver collection(string ...$ids)
 * @method DocumentResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection withDraftHeldBy(ActorReference $author)
 * @method DocumentResolver<Document> published(int|string $reference)
 * @method DocumentResolver<int> numberFor(string $id)
 * @method DocumentResolver<Document> forReferenceWithCurrentRevision(int|string $number)
 * @method DocumentResolver<bool> isSharedPublished(string $id)
 * @method ScopedRecordSelection sharedWithIdAndCurrentRevision(string $id)
 * @method ScopedRecordSelection sharedAmongWithCurrentRevision(list $ids)
 * @method ScopedRecordSelection amongWithRevisionCards(list $ids)
 * @method ScopedRecordSelection amongWithCurrentRevision(list $ids)
 * @method ScopedRecordSelection publishedNumberedWithDraft(int $number)
 *
 * @phpstan-method DocumentResolver<Collection<int, Document>> collection(string ...$ids)
 * @phpstan-method DocumentResolver<LengthAwarePaginator<int, Document>> paginator(RecordPage $page, string ...$ids)
 */
class DocumentResolver extends ModelResolver
{
    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    /**
     * The document whose open draft the author holds, with that draft.
     *
     * @return ScopedRecordSelection<Document>
     */
    protected static function scopeWithDraftHeldBy(ActorReference $author): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withDraftHeldBy($author)->with('draft'));
    }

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
     * @return ScopedRecordSelection<Document>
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
     * @return ScopedRecordSelection<Document>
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
     * @return ScopedRecordSelection<Document>
     */
    protected static function scopeAmongWithRevisionCards(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
    }

    /**
     * These documents with their current revision.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Document>
     */
    protected static function scopeAmongWithCurrentRevision(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
    }

    /**
     * The published document with this number and its draft.
     *
     * @return ScopedRecordSelection<Document>
     */
    protected static function scopePublishedNumberedWithDraft(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withDraft()
            ->withNumber($number));
    }
}
