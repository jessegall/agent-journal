<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\DocumentDraft;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DocumentDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DocumentDraft>
 *
 * @method DocumentDraftResolver one(string $id)
 * @method DocumentDraftResolver option(string $id)
 * @method DocumentDraftResolver collection(string ...$ids)
 * @method DocumentDraftResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forDocument(string $documentId)
 * @method ScopedRecordSelection withToken(string $documentId, string $token)
 * @method ScopedRecordSelection heldBy(ActorReference $author)
 * @method DocumentDraftResolver isBeingEdited(string $documentId)
 */
class DocumentDraftResolver extends ModelResolver
{
    /**
     * @return class-string<DocumentDraft>
     */
    public static function modelClass(): string
    {
        return DocumentDraft::class;
    }

    /**
     * The document's draft.
     *
     * @return ScopedRecordSelection<DocumentDraft>
     */
    protected static function scopeForDocument(string $documentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId));
    }

    /**
     * The document's draft that carries this token.
     *
     * @return ScopedRecordSelection<DocumentDraft>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }

    /**
     * The draft the author holds on any document, with its document.
     *
     * @return ScopedRecordSelection<DocumentDraft>
     */
    protected static function scopeHeldBy(ActorReference $author): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withDocument()
            ->withAuthorType($author->type)
            ->ofAuthor($author->id));
    }

    /**
     * Whether the document has a draft open.
     *
     * @return DocumentDraftResolver<bool>
     */
    protected static function scopeIsBeingEdited(string $documentId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsBeingEdited($query, $documentId));
    }

    /**
     * @param  JournalBuilder<DocumentDraft>  $query
     */
    private static function readIsBeingEdited(JournalBuilder $query, string $documentId): bool
    {
        return $query->ofDocument($documentId)->exists();
    }
}
