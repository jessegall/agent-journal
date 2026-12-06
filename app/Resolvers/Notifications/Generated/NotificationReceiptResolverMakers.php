<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Generated;

use App\Notifications\Models\NotificationReceipt;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Notifications\NotificationReceiptResolver;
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
 * The standard makers of NotificationReceiptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<NotificationReceipt>
 *
 * @phpstan-type NotificationReceiptRecordResult NotificationReceiptResolver<NotificationReceipt>&RecordResolver<NotificationReceipt>
 * @phpstan-type NotificationReceiptOptionResult NotificationReceiptResolver<Option<NotificationReceipt>>&OptionResolver<NotificationReceipt>
 * @phpstan-type NotificationReceiptCollectionResult NotificationReceiptResolver<Collection<int, NotificationReceipt>>&CollectionResolver<NotificationReceipt>
 * @phpstan-type NotificationReceiptPaginatorResult NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>>&PaginatorResolver<NotificationReceipt>
 */
trait NotificationReceiptResolverMakers
{
    /**
     * @use ResolvesRecords<NotificationReceipt, NotificationReceiptRecordResult, NotificationReceiptOptionResult, NotificationReceiptCollectionResult, NotificationReceiptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>
     */
    protected static function scopeOneById(string $id): NotificationReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>
     */
    protected static function scopeOptionalById(string $id): NotificationReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>
     */
    protected static function scopeManyById(string ...$ids): NotificationReceiptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): NotificationReceiptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationReceipt>): mixed) | RecordScope<NotificationReceipt>  $scope
     * @return NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>
     */
    public static function oneInScope(callable|RecordScope $scope): NotificationReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationReceipt>): mixed) | RecordScope<NotificationReceipt>  $scope
     * @return NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>
     */
    public static function optionalInScope(callable|RecordScope $scope): NotificationReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationReceipt>): mixed) | RecordScope<NotificationReceipt>  $scope
     * @return NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>
     */
    public static function manyInScope(callable|RecordScope $scope): NotificationReceiptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationReceipt>): mixed) | RecordScope<NotificationReceipt>  $scope
     * @return NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): NotificationReceiptResolver&PaginatorResolver {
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
     * A resolver of NotificationReceipt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<NotificationReceipt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<NotificationReceipt>
     */
    public static function modelClass(): string
    {
        return NotificationReceipt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(NotificationReceipt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(NotificationReceipt::class);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationReceipt>): NotificationReceipt  $read
     * @return NotificationReceiptResolver<NotificationReceipt>&RecordResolver<NotificationReceipt>
     */
    protected static function makeRecord(Closure $read): NotificationReceiptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends NotificationReceiptResolver<NotificationReceipt>
             *
             * @implements RecordResolver<NotificationReceipt>
             */
            class extends NotificationReceiptResolver implements RecordResolver
            {
                final public function resolve(): NotificationReceipt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationReceipt>): Option<NotificationReceipt>  $read
     * @return NotificationReceiptResolver<Option<NotificationReceipt>>&OptionResolver<NotificationReceipt>
     */
    protected static function makeOption(Closure $read): NotificationReceiptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends NotificationReceiptResolver<Option<NotificationReceipt>>
             *
             * @implements OptionResolver<NotificationReceipt>
             */
            class extends NotificationReceiptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationReceipt>): Collection<int, NotificationReceipt>  $read
     * @return NotificationReceiptResolver<Collection<int, NotificationReceipt>>&CollectionResolver<NotificationReceipt>
     */
    protected static function makeCollection(Closure $read): NotificationReceiptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends NotificationReceiptResolver<Collection<int, NotificationReceipt>>
             *
             * @implements CollectionResolver<NotificationReceipt>
             */
            class extends NotificationReceiptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationReceipt>): LengthAwarePaginator<int, NotificationReceipt>  $read
     * @return NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>>&PaginatorResolver<NotificationReceipt>
     */
    protected static function makePaginator(Closure $read): NotificationReceiptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>>
             *
             * @implements PaginatorResolver<NotificationReceipt>
             */
            class extends NotificationReceiptResolver implements PaginatorResolver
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
        $query = $this->readQuery(NotificationReceipt::query());

        return $this->readFrom($query);
    }
}
