<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SignInAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SignInAttempt>
 *
 * @method SignInAttemptResolver<SignInAttempt> one(string $id)
 * @method SignInAttemptResolver<Option<SignInAttempt>> option(string $id)
 * @method SignInAttemptResolver collection(string ...$ids)
 * @method SignInAttemptResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection shown()
 * @method ScopedRecordSelection liveFor(DriverKey $driver, SignInMethod $method, string|null $accountId)
 * @method ScopedRecordSelection liveForAccount(string $accountId)
 * @method SignInAttemptResolver<list<string>> watchIds()
 * @method SignInAttemptResolver<list<string>> cleanupIds()
 * @method SignInAttemptResolver<list<string>> orphanedGenerationIds()
 *
 * @phpstan-method SignInAttemptResolver<Collection<int, SignInAttempt>> collection(string ...$ids)
 * @phpstan-method SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> paginator(RecordPage $page, string ...$ids)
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
     * The sign-ins the Accounts page shows: the live ones and those that ended in the last minutes, newest first.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    protected static function scopeShown(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->shown(CarbonImmutable::now())
            ->newestFirst()
            ->limit(50));
    }

    /**
     * The sign-in of the driver by the method, for the account or a new one, that still runs; none when there is none.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    protected static function scopeLiveFor(
        DriverKey $driver,
        SignInMethod $method,
        string|null $accountId,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofSignIn($driver, $method, $accountId)
            ->newestFirst());
    }

    /**
     * The SignInAttempt records named liveOfAccount.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    protected static function scopeLiveForAccount(string $accountId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofAccount($accountId)
            ->newestFirst());
    }

    /**
     * The live sign-in attempts no one has seen for a minute, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    protected static function scopeWatchIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWatchIds($query));
    }

    /**
     * @param  JournalBuilder<SignInAttempt>  $query
     * @return list<string>
     */
    private static function readWatchIds(JournalBuilder $query): array
    {
        $before = CarbonImmutable::now()->subMinute();
        $attempts = $query->live()->lastSeenBefore($before)->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    /**
     * The sign-in attempts that need cleaning up, oldest first, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    protected static function scopeCleanupIds(): self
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
    protected static function scopeOrphanedGenerationIds(): self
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
