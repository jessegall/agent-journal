<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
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
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of IntegrationAccountResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<IntegrationAccount>
 *
 * @phpstan-type IntegrationAccountRecordResult IntegrationAccountResolver<IntegrationAccount>&RecordResolver<IntegrationAccount>
 * @phpstan-type IntegrationAccountOptionResult IntegrationAccountResolver<Option<IntegrationAccount>>&OptionResolver<IntegrationAccount>
 * @phpstan-type IntegrationAccountCollectionResult IntegrationAccountResolver<Collection<int, IntegrationAccount>>&CollectionResolver<IntegrationAccount>
 * @phpstan-type IntegrationAccountPaginatorResult IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>>&PaginatorResolver<IntegrationAccount>
 */
trait IntegrationAccountResolverMakers
{
    /**
     * @use ResolvesRecords<IntegrationAccount, IntegrationAccountRecordResult, IntegrationAccountOptionResult, IntegrationAccountCollectionResult, IntegrationAccountPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>
     */
    protected static function scopeOneById(string $id): IntegrationAccountResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>
     */
    protected static function scopeOptionalById(string $id): IntegrationAccountResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>
     */
    protected static function scopeManyById(string ...$ids): IntegrationAccountResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): IntegrationAccountResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<IntegrationAccount>): mixed) | RecordScope<IntegrationAccount>  $scope
     * @return IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>
     */
    public static function oneInScope(callable|RecordScope $scope): IntegrationAccountResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<IntegrationAccount>): mixed) | RecordScope<IntegrationAccount>  $scope
     * @return IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>
     */
    public static function optionalInScope(callable|RecordScope $scope): IntegrationAccountResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<IntegrationAccount>): mixed) | RecordScope<IntegrationAccount>  $scope
     * @return IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>
     */
    public static function manyInScope(callable|RecordScope $scope): IntegrationAccountResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<IntegrationAccount>): mixed) | RecordScope<IntegrationAccount>  $scope
     * @return IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): IntegrationAccountResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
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
     * The read is given the IntegrationAccount records the caller may read.
     *
     * @param  Closure(JournalBuilder<IntegrationAccount>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<IntegrationAccount>
     */
    public static function modelClass(): string
    {
        return IntegrationAccount::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(IntegrationAccount::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(IntegrationAccount::class);
    }

    /**
     * @param  Closure(JournalBuilder<IntegrationAccount>): IntegrationAccount  $read
     * @return IntegrationAccountResolver<IntegrationAccount>&RecordResolver<IntegrationAccount>
     */
    protected static function makeRecord(Closure $read): IntegrationAccountResolver&RecordResolver
    {
        return new
            /**
             * @extends IntegrationAccountResolver<IntegrationAccount>
             *
             * @implements RecordResolver<IntegrationAccount>
             */
            class($read) extends IntegrationAccountResolver implements RecordResolver
            {
                final public function resolve(): IntegrationAccount
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<IntegrationAccount>): Option<IntegrationAccount>  $read
     * @return IntegrationAccountResolver<Option<IntegrationAccount>>&OptionResolver<IntegrationAccount>
     */
    protected static function makeOption(Closure $read): IntegrationAccountResolver&OptionResolver
    {
        return new
            /**
             * @extends IntegrationAccountResolver<Option<IntegrationAccount>>
             *
             * @implements OptionResolver<IntegrationAccount>
             */
            class($read) extends IntegrationAccountResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<IntegrationAccount>): Collection<int, IntegrationAccount>  $read
     * @return IntegrationAccountResolver<Collection<int, IntegrationAccount>>&CollectionResolver<IntegrationAccount>
     */
    protected static function makeCollection(Closure $read): IntegrationAccountResolver&CollectionResolver
    {
        return new
            /**
             * @extends IntegrationAccountResolver<Collection<int, IntegrationAccount>>
             *
             * @implements CollectionResolver<IntegrationAccount>
             */
            class($read) extends IntegrationAccountResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<IntegrationAccount>): LengthAwarePaginator<int, IntegrationAccount>  $read
     * @return IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>>&PaginatorResolver<IntegrationAccount>
     */
    protected static function makePaginator(Closure $read): IntegrationAccountResolver&PaginatorResolver
    {
        return new
            /**
             * @extends IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>>
             *
             * @implements PaginatorResolver<IntegrationAccount>
             */
            class($read) extends IntegrationAccountResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };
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
        $query = $this->queryAsAsked(IntegrationAccount::query());

        return ($this->read)($query);
    }
}
