<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\SessionPolicyResolverMakers;
use App\Sessions\Models\SessionPolicy;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<SessionPolicy>
 *
 * @method static SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy> oneById(string $id)
 * @method static SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy> optionalById(string $id)
 * @method static SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy> manyById(string ...$ids)
 * @method static SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy> pageById(RecordPage $page, string ...$ids)
 * @method static SessionPolicyResolver<SessionPolicy> frozenFor(string $sessionId)
 * @method static ScopedRecordSelection<SessionPolicy, SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>, SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>, SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>, SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>> forSession(string $sessionId)
 * @method static SessionPolicyResolver<bool> isFrozenFor(string $sessionId)
 */
class SessionPolicyResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeFrozenFor(string $sessionId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readFrozenFor($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<SessionPolicy>  $query
     *
     * @throws StartRefused when the session has no frozen policy
     */
    private static function readFrozenFor(JournalBuilder $query, string $sessionId): SessionPolicy
    {
        return $query->ofSession($sessionId)->firstOr(StartRefused::throwing()->withoutFrozenPolicy($sessionId));
    }

    /**
     * The session's frozen policy.
     *
     * @return ScopedRecordSelection<SessionPolicy, SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>, SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>, SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>, SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>>
     */
    protected static function scopeForSession(string $sessionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSession($sessionId));
    }

    /**
     * Whether the session's policy is frozen.
     *
     * @return SessionPolicyResolver<bool>
     */
    protected static function scopeIsFrozenFor(string $sessionId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsFrozenFor($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<SessionPolicy>  $query
     */
    private static function readIsFrozenFor(JournalBuilder $query, string $sessionId): bool
    {
        return $query->ofSession($sessionId)->exists();
    }
}
