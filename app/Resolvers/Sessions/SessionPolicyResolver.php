<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionPolicyResolverMakers;
use App\Sessions\Models\SessionPolicy;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SessionPolicy records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionPolicyResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionPolicy>
 *
 * @method static ScopedRecords<SessionPolicy, SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>, SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>, SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>, SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>> ofSession(string $sessionId)
 */
class SessionPolicyResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SessionPolicyResolverMakers<T>
     */
    use SessionPolicyResolverMakers;

    /**
     * The session's frozen policy; a session started before its policy was frozen takes no turn and must be started
     * fresh.
     *
     * @return SessionPolicyResolver<SessionPolicy>
     */
    public static function frozenOf(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readFrozenOf($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<SessionPolicy>  $query
     *
     * @throws StartRefused when the session has no frozen policy
     */
    private static function readFrozenOf(JournalBuilder $query, string $sessionId): SessionPolicy
    {
        return $query->ofSession($sessionId)->firstOr(StartRefused::throwing()->withoutFrozenPolicy($sessionId));
    }

    /**
     * The session's frozen policy.
     *
     * @return ScopedRecords<SessionPolicy, SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>, SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>, SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>, SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>>
     */
    protected static function scopeOfSession(string $sessionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($sessionId));
    }

    /**
     * Whether the session's policy is frozen.
     *
     * @return SessionPolicyResolver<bool>
     */
    public static function isFrozenFor(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsFrozenFor($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<SessionPolicy>  $query
     */
    private static function readIsFrozenFor(JournalBuilder $query, string $sessionId): bool
    {
        return $query->ofSession($sessionId)->exists();
    }
}
