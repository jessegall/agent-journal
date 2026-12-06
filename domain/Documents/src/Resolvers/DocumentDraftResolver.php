<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<DocumentDraft>
 *
 * @method static ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> ofDocument(string $documentId)
 * @method static ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> withToken(string $documentId, string $token)
 * @method static ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>> heldBy(ActorReference $author)
 */
class DocumentDraftResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentDraftResolverMakers<T>
     */
    use DocumentDraftResolverMakers;

    /**
     * The document's draft.
     *
     * @return ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
     */
    protected static function scopeOfDocument(string $documentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId));
    }

    /**
     * The document's draft that carries this token.
     *
     * @return ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }

    /**
     * The draft the author holds on any document, with its document.
     *
     * @return ScopedRecords<DocumentDraft, DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>, DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>, DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>, DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>>
     */
    protected static function scopeHeldBy(ActorReference $author): ScopedRecords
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
    public static function isBeingEdited(string $documentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsBeingEdited($query, $documentId));
    }

    /**
     * @param  JournalBuilder<DocumentDraft>  $query
     */
    private static function readIsBeingEdited(JournalBuilder $query, string $documentId): bool
    {
        return $query->ofDocument($documentId)->exists();
    }
}
