<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The EvidencePermit records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, EvidencePermit>
 *
 * @method EvidencePermitResolver one(string $id)
 * @method EvidencePermitResolver option(string $id)
 * @method EvidencePermitResolver collection(string ...$ids)
 * @method EvidencePermitResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRequestWithId(string $permitId, string $requestId)
 * @method ScopedRecordSelection newestConsumedSampling(ShellRequest $request)
 */
class EvidencePermitResolver extends ModelResolver
{
    /**
     * @return class-string<EvidencePermit>
     */
    public static function modelClass(): string
    {
        return EvidencePermit::class;
    }

    /**
     * The request's permit with this id.
     *
     * @return ScopedRecordSelection<EvidencePermit>
     */
    protected static function scopeForRequestWithId(string $permitId, string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($permitId)->ofShellRequest($requestId));
    }

    /**
     * The request's sampling permits, the newest consumed first.
     *
     * @return ScopedRecordSelection<EvidencePermit>
     */
    protected static function scopeNewestConsumedSampling(ShellRequest $request): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sampling($request)->newestConsumedFirst());
    }
}
