<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\Shell\Models\EvidenceRead;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The EvidenceRead records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, EvidenceRead>
 *
 * @method EvidenceReadResolver one(string $id)
 * @method EvidenceReadResolver option(string $id)
 * @method EvidenceReadResolver collection(string ...$ids)
 * @method EvidenceReadResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRunReadBy(ProcessRun $run, ActorReference $reader, int $limit)
 */
class EvidenceReadResolver extends ModelResolver
{
    /**
     * @return class-string<EvidenceRead>
     */
    public static function modelClass(): string
    {
        return EvidenceRead::class;
    }

    /**
     * What the reader read of the run, at most this many.
     *
     * @return ScopedRecordSelection<EvidenceRead>
     */
    protected static function scopeForRunReadBy(ProcessRun $run, ActorReference $reader, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRunReadBy($run, $reader)->limit($limit));
    }
}
