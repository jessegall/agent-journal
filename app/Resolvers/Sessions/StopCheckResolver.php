<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Models\StopCheck;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The StopCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StopCheck>
 *
 * @method StopCheckResolver<StopCheck> one(string $id)
 * @method StopCheckResolver<Option<StopCheck>> option(string $id)
 * @method StopCheckResolver collection(string ...$ids)
 * @method StopCheckResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forStop(StopIdentity $stop)
 * @method ScopedRecordSelection withIdAndResults(string $attemptId)
 *
 * @phpstan-method StopCheckResolver<Collection<int, StopCheck>> collection(string ...$ids)
 * @phpstan-method StopCheckResolver<LengthAwarePaginator<int, StopCheck>> paginator(RecordPage $page, string ...$ids)
 */
class StopCheckResolver extends ModelResolver
{
    /**
     * @return class-string<StopCheck>
     */
    public static function modelClass(): string
    {
        return StopCheck::class;
    }

    /**
     * The check of this stop, whichever session's.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    protected static function scopeForStop(StopIdentity $stop): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(AgentSessionScope::class)
            ->ofStop($stop));
    }

    /**
     * The stop check with this id and its results.
     *
     * @return ScopedRecordSelection<StopCheck>
     */
    protected static function scopeWithIdAndResults(string $attemptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($attemptId));
    }
}
