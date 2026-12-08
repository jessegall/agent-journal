<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Scopes\DocumentResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 */
class DocumentResolver extends ModelResolver
{
    use DocumentResolverScopes;

    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    /**
     * The Document of the id; a missing one is refused by name.
     *
     * @return DocumentResolver<Document>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Document of the id, or none.
     *
     * @return DocumentResolver<Option<Document>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Document of the ids, in key order; a missing one is refused by name.
     *
     * @return DocumentResolver<Collection<int, Document>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The document whose open draft the author holds, with that draft.
     *
     * @return ScopedRecordSelection<Document>
     */
    public static function withDraftHeldBy(ActorReference $author): ScopedRecordSelection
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
    public static function published(int|string $reference): self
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

        if (self::isReferenceInteger($reference)) {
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
    public static function numberFor(string $id): self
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
    public static function forReferenceWithCurrentRevision(int|string $number): self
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

        if (self::isNumberInteger($number)) {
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
    public static function sharedWithIdAndCurrentRevision(string $id): ScopedRecordSelection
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
    public static function sharedAmongWithCurrentRevision(array $ids): ScopedRecordSelection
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
    public static function amongWithRevisionCards(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
    }

    /**
     * These documents with their current revision.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Document>
     */
    public static function amongWithCurrentRevision(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
    }

    /**
     * The published document with this number and its draft.
     *
     * @return ScopedRecordSelection<Document>
     */
    public static function publishedNumberedWithDraft(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withDraft()
            ->withNumber($number));
    }

    /** @phpstan-assert-if-true int $reference */
    private static function isReferenceInteger(int|string $reference): bool
    {
        return is_int($reference);
    }

    /** @phpstan-assert-if-true int $number */
    private static function isNumberInteger(int|string $number): bool
    {
        return is_int($number);
    }
}
