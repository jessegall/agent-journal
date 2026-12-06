<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\Generated\SignInAttemptResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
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
 * @implements ResolvesRecordsContract<SignInAttempt>
 *
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> shown()
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> liveFor(DriverKey $driver, SignInMethod $method, string|null $accountId)
 * @method static ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>> liveOfAccount(string $accountId)
 */
class SignInAttemptResolver extends ModelResolver implements ResolvesRecordsContract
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
        return self::withScope(static fn (JournalBuilder $query) => $query->shown(CarbonImmutable::now())->newestFirst()->limit(50));
    }

    /**
     * The sign-in of the driver by the method, for the account or a new one, that still runs; none when there is none.
     *
     * @return ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>>
     */
    protected static function scopeLiveFor(DriverKey $driver, SignInMethod $method, string|null $accountId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->live()->ofSignIn($driver, $method, $accountId)->newestFirst());
    }

    /**
     * The SignInAttempt records named liveOfAccount.
     *
     * @return ScopedRecords<SignInAttempt, SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>, SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>, SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>, SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>>
     */
    protected static function scopeLiveOfAccount(string $accountId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->live()->ofAccount($accountId)->newestFirst());
    }
}
