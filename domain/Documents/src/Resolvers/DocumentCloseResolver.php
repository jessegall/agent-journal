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
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Resolvers\Generated\DocumentCloseResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DocumentClose records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentCloseResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<DocumentClose>
 *
 * @method static DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose> oneById(string $id)
 * @method static DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose> optionalById(string $id)
 * @method static DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose> manyById(string ...$ids)
 * @method static DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>> lastClosedFirstFor(string $documentId)
 * @method static ScopedRecordSelection<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>> withToken(string $documentId, string $token)
 */
class DocumentCloseResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use DocumentCloseResolverMakers<T>
     */
    use DocumentCloseResolverMakers;

    /**
     * How the document's drafts ended, newest first.
     *
     * @return ScopedRecordSelection<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>>
     */
    protected static function scopeLastClosedFirstFor(string $documentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->lastClosedFirst());
    }

    /**
     * The close already recorded for a draft token of the document.
     *
     * @return ScopedRecordSelection<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }
}
