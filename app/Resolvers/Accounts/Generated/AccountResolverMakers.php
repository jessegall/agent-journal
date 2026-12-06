<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Generated;

use App\Accounts\Models\Account;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\RecordPage;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of AccountResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Account>
 *
 * @phpstan-type AccountRecordResult AccountResolver<Account>&RecordResolver<Account>
 * @phpstan-type AccountOptionResult AccountResolver<Option<Account>>&OptionResolver<Account>
 * @phpstan-type AccountCollectionResult AccountResolver<Collection<int, Account>>&CollectionResolver<Account>
 * @phpstan-type AccountPaginatorResult AccountResolver<LengthAwarePaginator<int, Account>>&PaginatorResolver<Account>
 */
trait AccountResolverMakers
{
    /**
     * @use ResolvesRecords<Account, AccountRecordResult, AccountOptionResult, AccountCollectionResult, AccountPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AccountResolver<Account> & RecordResolver<Account>
     */
    protected static function scopeOneById(string $id): AccountResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AccountResolver<Option<Account>> & OptionResolver<Account>
     */
    protected static function scopeOptionalById(string $id): AccountResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AccountResolver<Collection<int, Account>> & CollectionResolver<Account>
     */
    protected static function scopeManyById(string ...$ids): AccountResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AccountResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Account>): mixed) | RecordScope<Account>  $scope
     * @return AccountResolver<Account> & RecordResolver<Account>
     */
    public static function oneInScope(callable|RecordScope $scope): AccountResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Account>): mixed) | RecordScope<Account>  $scope
     * @return AccountResolver<Option<Account>> & OptionResolver<Account>
     */
    public static function optionalInScope(callable|RecordScope $scope): AccountResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Account>): mixed) | RecordScope<Account>  $scope
     * @return AccountResolver<Collection<int, Account>> & CollectionResolver<Account>
     */
    public static function manyInScope(callable|RecordScope $scope): AccountResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Account>): mixed) | RecordScope<Account>  $scope
     * @return AccountResolver<LengthAwarePaginator<int, Account>> & PaginatorResolver<Account>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AccountResolver&PaginatorResolver {
        $resolver = self::makePaginator(self::pageInScopeReader($page, $scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * The ids as the records hold them: lower-case, in their order.
     *
     * @param  array<string>  $ids
     * @return list<string>
     */
    private static function keysOf(array $ids): array
    {
        return array_values(array_map(strtolower(...), $ids));
    }

    /**
     * A resolver of Account records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Account>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Account>
     */
    public static function modelClass(): string
    {
        return Account::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Account::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Account::class);
    }

    /**
     * @param  Closure(JournalBuilder<Account>): Account  $read
     * @return AccountResolver<Account>&RecordResolver<Account>
     */
    protected static function makeRecord(Closure $read): AccountResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AccountResolver<Account>
             *
             * @implements RecordResolver<Account>
             */
            class extends AccountResolver implements RecordResolver
            {
                final public function resolve(): Account
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Account>): Option<Account>  $read
     * @return AccountResolver<Option<Account>>&OptionResolver<Account>
     */
    protected static function makeOption(Closure $read): AccountResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AccountResolver<Option<Account>>
             *
             * @implements OptionResolver<Account>
             */
            class extends AccountResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Account>): Collection<int, Account>  $read
     * @return AccountResolver<Collection<int, Account>>&CollectionResolver<Account>
     */
    protected static function makeCollection(Closure $read): AccountResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AccountResolver<Collection<int, Account>>
             *
             * @implements CollectionResolver<Account>
             */
            class extends AccountResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Account>): LengthAwarePaginator<int, Account>  $read
     * @return AccountResolver<LengthAwarePaginator<int, Account>>&PaginatorResolver<Account>
     */
    protected static function makePaginator(Closure $read): AccountResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AccountResolver<LengthAwarePaginator<int, Account>>
             *
             * @implements PaginatorResolver<Account>
             */
            class extends AccountResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @return Resolver<T>
     */
    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->readVisible(...));
    }

    /**
     * @return T
     */
    private function readVisible(): mixed
    {
        $query = $this->readQuery(Account::query());

        return $this->readFrom($query);
    }
}
