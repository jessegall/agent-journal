<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Models\SignInAttempt;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Accounts\Concerns\SignInAttemptResolverIdeSupport;
use App\Resolvers\Accounts\Scopes\SignInAttemptResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;

/**
 * The SignInAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SignInAttempt>
 */
class SignInAttemptResolver extends ModelResolver
{
    use SignInAttemptResolverIdeSupport;
    use SignInAttemptResolverScopes;

    /**
     * The sign-in attempts that need cleaning up, oldest first, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    public static function cleanupIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCleanupIds($query));
    }

    /**
     * @param  JournalBuilder<SignInAttempt>  $query
     * @return list<string>
     */
    private static function readCleanupIds(JournalBuilder $query): array
    {
        $attempts = $query->needsCleanup()->oldestFirst()->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    /**
     * The sign-in attempts whose generation was left behind, oldest first, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    public static function orphanedGenerationIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOrphanedGenerationIds($query));
    }

    /**
     * @param  JournalBuilder<SignInAttempt>  $query
     * @return list<string>
     */
    private static function readOrphanedGenerationIds(JournalBuilder $query): array
    {
        $attempts = $query->orphanedGeneration()->oldestFirst()->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    /**
     * The sign-ins the Accounts page shows: the live ones and those that ended in the last minutes, newest first.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    public static function shown(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->shown(CarbonImmutable::now())
            ->newestFirst()
            ->limit(50));
    }
}
