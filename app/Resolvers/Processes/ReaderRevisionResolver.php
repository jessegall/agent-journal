<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderRevision>
 *
 * @method ReaderRevisionResolver one(string $id)
 * @method ReaderRevisionResolver option(string $id)
 * @method ReaderRevisionResolver collection(string ...$ids)
 * @method ReaderRevisionResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forShellRequest(string $requestId, int $limit)
 * @method ScopedRecordSelection forShellRequestWithId(string $requestId, string $readerId)
 */
class ReaderRevisionResolver extends ModelResolver
{
    /**
     * @return class-string<ReaderRevision>
     */
    public static function modelClass(): string
    {
        return ReaderRevision::class;
    }

    /**
     * The request's reader revisions, at most the limit.
     *
     * @return ScopedRecordSelection<ReaderRevision>
     */
    protected static function scopeForShellRequest(string $requestId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));
    }

    /**
     * The request's reader revision with this id.
     *
     * @return ScopedRecordSelection<ReaderRevision>
     */
    protected static function scopeForShellRequestWithId(string $requestId, string $readerId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->whereKey($readerId));
    }
}
