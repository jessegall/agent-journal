<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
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
 * The standard makers of ShellReceiptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShellReceipt>
 *
 * @phpstan-type ShellReceiptRecordResult ShellReceiptResolver<ShellReceipt>&RecordResolver<ShellReceipt>
 * @phpstan-type ShellReceiptOptionResult ShellReceiptResolver<Option<ShellReceipt>>&OptionResolver<ShellReceipt>
 * @phpstan-type ShellReceiptCollectionResult ShellReceiptResolver<Collection<int, ShellReceipt>>&CollectionResolver<ShellReceipt>
 * @phpstan-type ShellReceiptPaginatorResult ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>>&PaginatorResolver<ShellReceipt>
 */
trait ShellReceiptResolverMakers
{
    /**
     * @use ResolvesRecords<ShellReceipt, ShellReceiptRecordResult, ShellReceiptOptionResult, ShellReceiptCollectionResult, ShellReceiptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>
     */
    protected static function scopeOneById(string $id): ShellReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>
     */
    protected static function scopeOptionalById(string $id): ShellReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>
     */
    protected static function scopeManyById(string ...$ids): ShellReceiptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShellReceiptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShellReceipt>): mixed) | RecordScope<ShellReceipt>  $scope
     * @return ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>
     */
    public static function oneInScope(callable|RecordScope $scope): ShellReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellReceipt>): mixed) | RecordScope<ShellReceipt>  $scope
     * @return ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShellReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellReceipt>): mixed) | RecordScope<ShellReceipt>  $scope
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>
     */
    public static function manyInScope(callable|RecordScope $scope): ShellReceiptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellReceipt>): mixed) | RecordScope<ShellReceipt>  $scope
     * @return ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShellReceiptResolver&PaginatorResolver {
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
     * A resolver of ShellReceipt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShellReceipt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShellReceipt>
     */
    public static function modelClass(): string
    {
        return ShellReceipt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShellReceipt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShellReceipt::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShellReceipt>): ShellReceipt  $read
     * @return ShellReceiptResolver<ShellReceipt>&RecordResolver<ShellReceipt>
     */
    protected static function makeRecord(Closure $read): ShellReceiptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShellReceiptResolver<ShellReceipt>
             *
             * @implements RecordResolver<ShellReceipt>
             */
            class extends ShellReceiptResolver implements RecordResolver
            {
                final public function resolve(): ShellReceipt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellReceipt>): Option<ShellReceipt>  $read
     * @return ShellReceiptResolver<Option<ShellReceipt>>&OptionResolver<ShellReceipt>
     */
    protected static function makeOption(Closure $read): ShellReceiptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShellReceiptResolver<Option<ShellReceipt>>
             *
             * @implements OptionResolver<ShellReceipt>
             */
            class extends ShellReceiptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellReceipt>): Collection<int, ShellReceipt>  $read
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>>&CollectionResolver<ShellReceipt>
     */
    protected static function makeCollection(Closure $read): ShellReceiptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShellReceiptResolver<Collection<int, ShellReceipt>>
             *
             * @implements CollectionResolver<ShellReceipt>
             */
            class extends ShellReceiptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellReceipt>): LengthAwarePaginator<int, ShellReceipt>  $read
     * @return ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>>&PaginatorResolver<ShellReceipt>
     */
    protected static function makePaginator(Closure $read): ShellReceiptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>>
             *
             * @implements PaginatorResolver<ShellReceipt>
             */
            class extends ShellReceiptResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShellReceipt::query());

        return $this->readFrom($query);
    }
}
