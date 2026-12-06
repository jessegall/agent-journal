<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\Generated\DocumentDraftResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DocumentDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentDraftResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<DocumentDraft>
 *
 * @method static DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft> oneById(string $id)
 * @method static DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft> optionalById(string $id)
 * @method static DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft> manyById(string ...$ids)
 * @method static DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> forDocument(string $documentId)
 * @method static ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> withToken(string $documentId, string $token)
 * @method static ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> heldBy(ActorReference $author)
 * @method static DocumentDraftResolver<bool> isBeingEdited(string $documentId)
 */
class DocumentDraftResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use DocumentDraftResolverMakers<T>
     */
    use DocumentDraftResolverMakers;

    /**
     * The document's draft.
     *
     * @return ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
     */
    protected static function scopeForDocument(string $documentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId));
    }

    /**
     * The document's draft that carries this token.
     *
     * @return ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }

    /**
     * The draft the author holds on any document, with its document.
     *
     * @return ScopedRecordSelection<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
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
