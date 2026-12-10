<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Accounts;

use App\Deprecated\Accounts\Eloquent\AccountOwnerScope;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\Account;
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
 * The Account records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Account>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method AccountResolver<T> byId(string $id)
 * @method AccountResolver<T> byIds(list<string> $ids)
 * @method AccountResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AccountResolver<T> ignoringMissing()
 * @method AccountResolver<T> byLabel()
 * @method AccountResolver<T> ofDriver(DriverKey $driver)
 * @method AccountResolver<T> ofDriverAcrossOwners(string $driver)
 * @method AccountResolver<T> ofDriverOfAccount(string $accountId)
 * @method AccountResolver<T> signedInBy(SignInMethod $method)
 * @method AccountResolver<T> labelled(string $label)
 * @method AccountResolver<T> startDefault()
 * @method AccountResolver<T> createdBefore(CarbonImmutable $moment)
 * @method AccountResolver<T> createdAfter(CarbonImmutable $moment)
 * @method AccountResolver<T> oldestFirst()
 * @method AccountResolver<T> newestFirst()
 * @method AccountResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class AccountResolver extends ModelResolver
{
    /**
     * @return class-string<Account>
     */
    public static function modelClass(): string
    {
        return Account::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return AccountResolver<Account>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return AccountResolver<Option<Account>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AccountResolver<Collection<int, Account>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AccountResolver<LengthAwarePaginator<int, Account>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
}
