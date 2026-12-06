<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Sessions\Models\SessionPolicy;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SessionPolicy records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SessionPolicy>
 *
 * @method SessionPolicyResolver one(string $id)
 * @method SessionPolicyResolver option(string $id)
 * @method SessionPolicyResolver collection(string ...$ids)
 * @method SessionPolicyResolver paginator(RecordPage $page, string ...$ids)
 * @method SessionPolicyResolver frozenFor(string $sessionId)
 * @method ScopedRecordSelection forSession(string $sessionId)
 * @method SessionPolicyResolver isFrozenFor(string $sessionId)
 */
class SessionPolicyResolver extends ModelResolver
{
    /**
     * @return class-string<SessionPolicy>
     */
    public static function modelClass(): string
    {
        return SessionPolicy::class;
    }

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
     * @return ScopedRecordSelection<SessionPolicy>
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
