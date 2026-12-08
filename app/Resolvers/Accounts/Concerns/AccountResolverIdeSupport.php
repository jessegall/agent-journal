<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Concerns;

use App\Accounts\Models\Account;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of AccountResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait AccountResolverIdeSupport
{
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return AccountResolver<Collection<int, Account>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
