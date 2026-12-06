<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\Generated\AccountResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Scope;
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
 * @implements SubjectResolver<Account>
 *
 * @method static AccountResolver<Account> & RecordResolver<Account> oneById(string $id)
 * @method static AccountResolver<Option<Account>> & OptionResolver<Account> optionalById(string $id)
 * @method static AccountResolver<Collection<int, Account>> & CollectionResolver<Account> manyById(string ...$ids)
 * @method static AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>> defaultsFor(DriverKey $driver)
 * @method static ScopedRecordSelection<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>> listed()
 * @method static AccountResolver<LengthAwarePaginator<int, Account>> listedPage(int $page, int $size)
 * @method static AccountResolver<bool> hasAnyFor(DriverKey $driver)
 * @method static AccountResolver<bool> hasAny()
 * @method static AccountResolver<bool> isKept(string $accountId)
 * @method static AccountResolver<Account|null> terminal(TerminalDriver $driver, string $hostMachineName)
 */
class AccountResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AccountResolverMakers<T>
     */
    use AccountResolverMakers;

    /**
     * The driver's default accounts: one, or none before the owner chose one.
     *
     * @return ScopedRecordSelection<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>>
     */
    protected static function scopeDefaultsFor(DriverKey $driver): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDriver($driver)->startDefault()->limit(10));
    }

    /**
     * Every account, by label.
     *
     * @return ScopedRecordSelection<Account, AccountResolver<Account> & RecordResolver<Account>, AccountResolver<Option<Account>> & OptionResolver<Account>, AccountResolver<Collection<int, Account>> & CollectionResolver<Account>, AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>>
     */
    protected static function scopeListed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byLabel());
    }

    /**
     * One page of the accounts, by label.
     *
     * @return AccountResolver<LengthAwarePaginator<int, Account>>
     */
    protected static function scopeListedPage(int $page, int $size): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readListedPage($query, $page, $size));
    }

    /**
     * @param  JournalBuilder<Account>  $query
     * @return LengthAwarePaginator<int, Account>
     */
    private static function readListedPage(JournalBuilder $query, int $page, int $size): LengthAwarePaginator
    {
        return $query->byLabel()->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Whether the driver has an account, asked by the journal's own seeding, which acts for nobody.
     *
     * @return AccountResolver<bool>
     */
    protected static function scopeHasAnyFor(DriverKey $driver): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAnyFor($query, $driver));
    }

    /**
     * @param  JournalBuilder<Account>  $query
     */
    private static function readHasAnyFor(JournalBuilder $query, DriverKey $driver): bool
    {
        return $query->withoutGlobalScope(AccountOwnerScope::class)->ofDriver($driver)->exists();
    }

    /**
     * Whether any account exists to start an agent on.
     *
     * @return AccountResolver<bool>
     */
    protected static function scopeHasAny(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAny($query));
    }

    /**
     * @param  JournalBuilder<Account>  $query
     */
    private static function readHasAny(JournalBuilder $query): bool
    {
        return $query->exists();
    }

    /**
     * Whether the account is still kept, asked by the journal's own cleanup, which acts for nobody and so would see
     * no account through the owner's read scope.
     *
     * @return AccountResolver<bool>
     */
    protected static function scopeIsKept(string $accountId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsKept($query, $accountId));
    }

    /**
     * @param  JournalBuilder<Account>  $query
     */
    private static function readIsKept(JournalBuilder $query, string $accountId): bool
    {
        return $query->withoutGlobalScope(AccountOwnerScope::class)->whereKey($accountId)->exists();
    }

    /**
     * The host machine's account of the terminal driver; none before its first terminal session.
     *
     * @return AccountResolver<Account|null>
     */
    protected static function scopeTerminal(TerminalDriver $driver, string $hostMachineName): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTerminal($query, $driver, $hostMachineName));
    }

    /**
     * @param  JournalBuilder<Account>  $query
     */
    private static function readTerminal(
        JournalBuilder $query,
        TerminalDriver $driver,
        string $hostMachineName,
    ): Account|null {
        $accounts = $query->ofDriver($driver->key())->signedInBy(SignInMethod::Terminal);

        return $accounts->labelled($hostMachineName)->first();
    }
}
