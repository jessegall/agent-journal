<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Models\SignInAttempt;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Accounts\Concerns\SignInAttemptResolverIdeSupport;
use App\Resolvers\Accounts\Scopes\SignInAttemptResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Drivers\DriverKey;
use Carbon\CarbonImmutable;

/**
 * The SignInAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SignInAttempt>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SignInAttemptResolver<SignInAttempt> one(string $id)
 * @method static SignInAttemptResolver<Option<SignInAttempt>> option(string $id)
 * @method static SignInAttemptResolver<Collection<int, SignInAttempt>> collection(string|iterable ...$ids)
 * @method SignInAttemptResolver<T> byId(string $id)
 * @method SignInAttemptResolver<T> byIds(list<string> $ids)
 * @method SignInAttemptResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SignInAttemptResolver<T> ignoringMissing()
 * @method SignInAttemptResolver<T> oldestFirst()
 * @method SignInAttemptResolver<T> unwatched(int $limit)
 * @method SignInAttemptResolver<T> liveOfDriver(DriverKey $driver)
 * @method SignInAttemptResolver<T> shownNow()
 * @method SignInAttemptResolver<T> newestFirst()
 * @method SignInAttemptResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SignInAttemptResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SignInAttemptResolver<T> updatedSince(CarbonImmutable $moment)
 */
class SignInAttemptResolver extends ModelResolver
{
    /**
     * @return class-string<SignInAttempt>
     */
    public static function modelClass(): string
    {
        return SignInAttempt::class;
    }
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
}
