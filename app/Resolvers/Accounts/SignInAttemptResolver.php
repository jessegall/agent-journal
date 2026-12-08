<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Accounts\Scopes\SignInAttemptResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use SignInAttemptResolverScopes;

    /**
     * @return class-string<SignInAttempt>
     */
    public static function modelClass(): string
    {
        return SignInAttempt::class;
    }

    /**
     * The SignInAttempt of the id; a missing one is refused by name.
     *
     * @return SignInAttemptResolver<SignInAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SignInAttempt of the id, or none.
     *
     * @return SignInAttemptResolver<Option<SignInAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SignInAttempt of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The sign-in of the driver by the method, for the account or a new one, that still runs; none when there is none.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    public static function liveFor(
        DriverKey $driver,
        SignInMethod $method,
        string|null $accountId = null,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofSignIn($driver, $method, $accountId)
            ->newestFirst());
    }

    /**
     * The live sign-in attempts no one has seen for a minute, at most a hundred.
     *
     * @return SignInAttemptResolver<list<string>>
     */
    public static function watchIds(): self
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
     * The SignInAttempt records named liveOfAccount.
     *
     * @return ScopedRecordSelection<SignInAttempt>
     */
    public static function liveForAccount(string $accountId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->live()
            ->ofAccount($accountId)
            ->newestFirst());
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
