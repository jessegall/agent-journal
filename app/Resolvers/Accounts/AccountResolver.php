<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Models\Account;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\Generated\AccountResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Account records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AccountResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Account>
 *
 * @method static ScopedRecords<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>> defaultsOf(DriverKey $driver)
 * @method static ScopedRecords<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>> listed()
 */
class AccountResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AccountResolverMakers<T>
     */
    use AccountResolverMakers;

    /**
     * The driver's default accounts: one, or none before the owner chose one.
     *
     * @return ScopedRecords<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>>
     */
    protected static function scopeDefaultsOf(DriverKey $driver): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDriver($driver)->startDefault()->limit(10));
    }

    /**
     * Every account, by label.
     *
     * @return ScopedRecords<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>>
     */
    protected static function scopeListed(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byLabel());
    }
}
