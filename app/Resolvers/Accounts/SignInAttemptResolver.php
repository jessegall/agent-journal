<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\Generated\SignInAttemptResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SignInAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SignInAttemptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SignInAttempt>
 *
 * @method static SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt> oneById(string $id)
 * @method static SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt> optionalById(string $id)
 * @method static SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt> manyById(string ...$ids)
 * @method static SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> shown()
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> liveFor(DriverKey $driver, SignInMethod $method, string|null $accountId)
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> liveOfAccount(string $accountId)
 * @method static SignInAttemptResolver<SignInAttempt> byId(string $attemptId)
 * @method static SignInAttemptResolver<list<string>> watchIds()
 * @method static SignInAttemptResolver<list<string>> cleanupIds()
 * @method static SignInAttemptResolver<list<string>> orphanedGenerationIds()
 * @method static SignInAttemptResolver<SignInAttempt> lockedById(string $attemptId)
 */
class SignInAttemptResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SignInAttemptResolverMakers<T>
     */
    use SignInAttemptResolverMakers;

    /**
     * The sign-ins the Accounts page shows: the live ones and those that ended in the last minutes, newest first.
     *
     * @return ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>>
     */
    protected static function scopeShown(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->shown(CarbonImmutable::now())
            ->newestFirst()
            ->limit(50));
    }

    /**
     * The sign-in of the driver by the method, for the account or a new one, that still runs; none when there is none.
     *
     * @return ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>>
     */
    protected static function scopeLiveFor(
        DriverKey $driver,
        SignInMethod $method,
        string|null $accountId,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofSignIn($driver, $method, $accountId)
            ->newestFirst());
    }

    /**
     * The SignInAttempt records named liveOfAccount.
     *
     * @return ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>>
     */
    protected static function scopeLiveOfAccount(string $accountId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofAccount($accountId)
            ->newestFirst());
    }

    /**
     * The sign-in attempt with this id.
     *
     * @return SignInAttemptResolver<SignInAttempt>
     */
    protected static function scopeById(string $attemptId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readById($query, $attemptId));
    }

    /**
     * @param  JournalBuilder<SignInAttempt>  $query
     */
    private static function readById(JournalBuilder $query, string $attemptId): SignInAttempt
    {
        return $query->whereKey($attemptId)->firstOrFail();
    }

    /**
     * The live sign-in attempts no one has seen for a minute, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    protected static function scopeWatchIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readWatchIds($query));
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
        return new self(static fn (JournalBuilder $query) => self::readCleanupIds($query));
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
        return new self(static fn (JournalBuilder $query) => self::readOrphanedGenerationIds($query));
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
     * The sign-in attempt with this id, locked.
     *
     * @return SignInAttemptResolver<SignInAttempt>
     */
    protected static function scopeLockedById(string $attemptId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedById($query, $attemptId));
    }

    /**
     * @param  JournalBuilder<SignInAttempt>  $query
     */
    private static function readLockedById(JournalBuilder $query, string $attemptId): SignInAttempt
    {
        return $query->locked()->whereKey($attemptId)->firstOrFail();
    }
}
