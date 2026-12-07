<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubHandover>
 *
 * @method GithubHandoverResolver<GithubHandover> one(string $id)
 * @method GithubHandoverResolver<Option<GithubHandover>> option(string $id)
 * @method GithubHandoverResolver collection(string ...$ids)
 * @method GithubHandoverResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection waitingOn(string $codeDigest)
 * @method GithubHandoverResolver<bool> isWaitingFor(string $codeDigest)
 *
 * @phpstan-method GithubHandoverResolver<Collection<int, GithubHandover>> collection(string ...$ids)
 * @phpstan-method GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> paginator(RecordPage $page, string ...$ids)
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
    protected static function scopeWaitingOn(string $codeDigest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
    }

    /**
     * Whether a live handover waits on the code of this digest, so its script may be served.
     *
     * @return GithubHandoverResolver<bool>
     */
    protected static function scopeIsWaitingFor(string $codeDigest): self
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
