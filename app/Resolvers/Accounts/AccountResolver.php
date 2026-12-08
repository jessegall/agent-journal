<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Drivers\Contracts\TerminalDriver;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Accounts\Scopes\AccountResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Account records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Account>
 */
class AccountResolver extends ModelResolver
{
    use AccountResolverScopes;

    /**
     * @return class-string<Account>
     */
    public static function modelClass(): string
    {
        return Account::class;
    }

    /**
     * The Account of the id; a missing one is refused by name.
     *
     * @return AccountResolver<Account>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Account of the id, or none.
     *
     * @return AccountResolver<Option<Account>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Account of the ids, in key order; a missing one is refused by name.
     *
     * @return AccountResolver<Collection<int, Account>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The accounts an agent starts on by default.
     */
    public function startDefault(): static
    {
        return $this->within(new PredicateScope('startDefault'));
    }

    /**
     * Every account, by label.
     *
     * @return ScopedRecordSelection<Account>
     */
    public static function listed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byLabel());
    }

    /**
     * One page of the accounts, by label.
     *
     * @return AccountResolver<LengthAwarePaginator<int, Account>>
     */
    public static function listedPage(int $page, int $size): self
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
     * Whether any account exists to start an agent on.
     *
     * @return AccountResolver<bool>
     */
    public static function hasAny(): self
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
    public static function isKept(string $accountId): self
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
    public static function terminal(TerminalDriver $driver, string $hostMachineName): self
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
