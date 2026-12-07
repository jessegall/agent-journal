<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Models\StopCheck;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The StopCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StopCheck>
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
    public static function forStop(StopIdentity $stop): ScopedRecordSelection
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
    public static function withIdAndResults(string $attemptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($attemptId));
    }
}
