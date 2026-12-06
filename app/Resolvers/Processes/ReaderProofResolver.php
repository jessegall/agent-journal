<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderProof;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderProof records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderProof>
 *
 * @method ReaderProofResolver one(string $id)
 * @method ReaderProofResolver option(string $id)
 * @method ReaderProofResolver collection(string ...$ids)
 * @method ReaderProofResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forReaderRevisionWithId(string $revisionId, string $proofId)
 */
class ReaderProofResolver extends ModelResolver
{
    /**
     * @return class-string<ReaderProof>
     */
    public static function modelClass(): string
    {
        return ReaderProof::class;
    }

    /**
     * The reader revision's proof with this id.
     *
     * @return ScopedRecordSelection<ReaderProof>
     */
    protected static function scopeForReaderRevisionWithId(string $revisionId, string $proofId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReaderRevision($revisionId)->whereKey($proofId));
    }
}
