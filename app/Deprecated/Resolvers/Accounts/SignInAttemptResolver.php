<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Accounts;

use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return SignInAttemptResolver<SignInAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SignInAttemptResolver<Option<SignInAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
