<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Models\StopCheck;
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
 * The standard makers of StopCheckResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<StopCheck>
 *
 * @phpstan-type StopCheckRecordResult StopCheckResolver<StopCheck>&RecordResolver<StopCheck>
 * @phpstan-type StopCheckOptionResult StopCheckResolver<Option<StopCheck>>&OptionResolver<StopCheck>
 * @phpstan-type StopCheckCollectionResult StopCheckResolver<Collection<int, StopCheck>>&CollectionResolver<StopCheck>
 * @phpstan-type StopCheckPaginatorResult StopCheckResolver<LengthAwarePaginator<int, StopCheck>>&PaginatorResolver<StopCheck>
 */
trait StopCheckResolverMakers
{
    /**
     * @use ResolvesRecords<StopCheck, StopCheckRecordResult, StopCheckOptionResult, StopCheckCollectionResult, StopCheckPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return StopCheckResolver<StopCheck> & RecordResolver<StopCheck>
     */
    protected static function scopeOneById(string $id): StopCheckResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>
     */
    protected static function scopeOptionalById(string $id): StopCheckResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>
     */
    protected static function scopeManyById(string ...$ids): StopCheckResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): StopCheckResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<StopCheck>): mixed) | RecordScope<StopCheck>  $scope
     * @return StopCheckResolver<StopCheck> & RecordResolver<StopCheck>
     */
    public static function oneInScope(callable|RecordScope $scope): StopCheckResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<StopCheck>): mixed) | RecordScope<StopCheck>  $scope
     * @return StopCheckResolver<Option<StopCheck>> & OptionResolver<StopCheck>
     */
    public static function optionalInScope(callable|RecordScope $scope): StopCheckResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<StopCheck>): mixed) | RecordScope<StopCheck>  $scope
     * @return StopCheckResolver<Collection<int, StopCheck>> & CollectionResolver<StopCheck>
     */
    public static function manyInScope(callable|RecordScope $scope): StopCheckResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<StopCheck>): mixed) | RecordScope<StopCheck>  $scope
     * @return StopCheckResolver<LengthAwarePaginator<int, StopCheck>> & PaginatorResolver<StopCheck>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): StopCheckResolver&PaginatorResolver {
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
     * A resolver of StopCheck records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<StopCheck>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<StopCheck>
     */
    public static function modelClass(): string
    {
        return StopCheck::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(StopCheck::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(StopCheck::class);
    }

    /**
     * @param  Closure(JournalBuilder<StopCheck>): StopCheck  $read
     * @return StopCheckResolver<StopCheck>&RecordResolver<StopCheck>
     */
    protected static function makeRecord(Closure $read): StopCheckResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends StopCheckResolver<StopCheck>
             *
             * @implements RecordResolver<StopCheck>
             */
            class extends StopCheckResolver implements RecordResolver
            {
                final public function resolve(): StopCheck
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<StopCheck>): Option<StopCheck>  $read
     * @return StopCheckResolver<Option<StopCheck>>&OptionResolver<StopCheck>
     */
    protected static function makeOption(Closure $read): StopCheckResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends StopCheckResolver<Option<StopCheck>>
             *
             * @implements OptionResolver<StopCheck>
             */
            class extends StopCheckResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<StopCheck>): Collection<int, StopCheck>  $read
     * @return StopCheckResolver<Collection<int, StopCheck>>&CollectionResolver<StopCheck>
     */
    protected static function makeCollection(Closure $read): StopCheckResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends StopCheckResolver<Collection<int, StopCheck>>
             *
             * @implements CollectionResolver<StopCheck>
             */
            class extends StopCheckResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<StopCheck>): LengthAwarePaginator<int, StopCheck>  $read
     * @return StopCheckResolver<LengthAwarePaginator<int, StopCheck>>&PaginatorResolver<StopCheck>
     */
    protected static function makePaginator(Closure $read): StopCheckResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends StopCheckResolver<LengthAwarePaginator<int, StopCheck>>
             *
             * @implements PaginatorResolver<StopCheck>
             */
            class extends StopCheckResolver implements PaginatorResolver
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
        $query = $this->readQuery(StopCheck::query());

        return $this->readFrom($query);
    }
}
