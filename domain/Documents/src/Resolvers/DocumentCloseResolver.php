<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\DocumentClose;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DocumentClose records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DocumentClose>
 *
 * @method DocumentCloseResolver one(string $id)
 * @method DocumentCloseResolver option(string $id)
 * @method DocumentCloseResolver collection(string ...$ids)
 * @method DocumentCloseResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection lastClosedFirstFor(string $documentId)
 * @method ScopedRecordSelection withToken(string $documentId, string $token)
 */
class DocumentCloseResolver extends ModelResolver
{
    /**
     * @return class-string<DocumentClose>
     */
    public static function modelClass(): string
    {
        return DocumentClose::class;
    }

    /**
     * How the document's drafts ended, newest first.
     *
     * @return ScopedRecordSelection<DocumentClose>
     */
    protected static function scopeLastClosedFirstFor(string $documentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->lastClosedFirst());
    }

    /**
     * The close already recorded for a draft token of the document.
     *
     * @return ScopedRecordSelection<DocumentClose>
     */
    protected static function scopeWithToken(string $documentId, string $token): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDocument($documentId)->withToken($token));
    }
}
