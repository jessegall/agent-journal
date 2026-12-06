<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionPolicyResolverMakers;
use App\Sessions\Models\SessionPolicy;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The SessionPolicy records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionPolicyResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionPolicy>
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
}
