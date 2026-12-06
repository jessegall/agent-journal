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
 * @implements ResolvesRecordsContract<DocumentClose>
 *
 * @method static ScopedRecords<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>> lastClosedFirstOf(string $documentId)
 * @method static ScopedRecords<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>> withToken(string $documentId, string $token)
 */
class DocumentCloseResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentCloseResolverMakers<T>
     */
    use DocumentCloseResolverMakers;

    /**
     * How the document's drafts ended, newest first.
     *
     * @return ScopedRecords<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>>
     */
    protected static function scopeLastClosedFirstOf(string $documentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->lastClosedFirst());
    }

    /**
     * The close already recorded for a draft token of the document.
     *
     * @return ScopedRecords<DocumentClose, DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>, DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>, DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>, DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }
}
