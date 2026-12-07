<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Exception;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubHandover>
 */
class GithubHandoverResolver extends ModelResolver
{
    /**
     * @return class-string<GithubHandover>
     */
    public static function modelClass(): string
    {
        return GithubHandover::class;
    }

    /**
     * A handover is read in scope only by the code it waits on, so finding none means the code is unknown.
     */
    protected static function missingInScope(): Exception
    {
        return GithubHandoverRefused::codeUnknown();
    }

    /**
     * The live handover waiting on the code of this digest; none when no handover waits on it.
     *
     * @return ScopedRecordSelection<GithubHandover>
     */
    public static function waitingOn(string $codeDigest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
    }

    /**
     * Whether a live handover waits on the code of this digest, so its script may be served.
     *
     * @return GithubHandoverResolver<bool>
     */
    public static function isWaitingFor(string $codeDigest): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsWaitingFor($query, $codeDigest));
    }

    /**
     * @param  JournalBuilder<GithubHandover>  $query
     */
    private static function readIsWaitingFor(JournalBuilder $query, string $codeDigest): bool
    {
        return $query->acrossActors()->waitingOn($codeDigest)->exists();
    }
}
