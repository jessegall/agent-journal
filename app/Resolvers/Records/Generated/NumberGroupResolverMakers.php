<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Records\Models\NumberGroup;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Records\NumberGroupResolver;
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
 * The standard makers of NumberGroupResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements TargetResolver<NumberGroup>
 *
 * @phpstan-type NumberGroupRecordResult NumberGroupResolver<NumberGroup>&RecordResolver<NumberGroup>
 * @phpstan-type NumberGroupOptionResult NumberGroupResolver<Option<NumberGroup>>&OptionResolver<NumberGroup>
 * @phpstan-type NumberGroupCollectionResult NumberGroupResolver<Collection<int, NumberGroup>>&CollectionResolver<NumberGroup>
 * @phpstan-type NumberGroupPaginatorResult NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>>&PaginatorResolver<NumberGroup>
 */
trait NumberGroupResolverMakers
{
    /**
     * @use ResolvesRecords<NumberGroup, NumberGroupRecordResult, NumberGroupOptionResult, NumberGroupCollectionResult, NumberGroupPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return NumberGroupResolver<NumberGroup> & RecordResolver<NumberGroup>
     */
    protected static function scopeOneById(string $id): NumberGroupResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NumberGroupResolver<Option<NumberGroup>> & OptionResolver<NumberGroup>
     */
    protected static function scopeOptionalById(string $id): NumberGroupResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NumberGroupResolver<Collection<int, NumberGroup>> & CollectionResolver<NumberGroup>
     */
    protected static function scopeManyById(string ...$ids): NumberGroupResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>> & PaginatorResolver<NumberGroup>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): NumberGroupResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<NumberGroup>): mixed) | RecordScope<NumberGroup>  $scope
     * @return NumberGroupResolver<NumberGroup> & RecordResolver<NumberGroup>
     */
    public static function oneInScope(callable|RecordScope $scope): NumberGroupResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NumberGroup>): mixed) | RecordScope<NumberGroup>  $scope
     * @return NumberGroupResolver<Option<NumberGroup>> & OptionResolver<NumberGroup>
     */
    public static function optionalInScope(callable|RecordScope $scope): NumberGroupResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NumberGroup>): mixed) | RecordScope<NumberGroup>  $scope
     * @return NumberGroupResolver<Collection<int, NumberGroup>> & CollectionResolver<NumberGroup>
     */
    public static function manyInScope(callable|RecordScope $scope): NumberGroupResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NumberGroup>): mixed) | RecordScope<NumberGroup>  $scope
     * @return NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>> & PaginatorResolver<NumberGroup>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): NumberGroupResolver&PaginatorResolver {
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
     * A resolver of NumberGroup records that reads them with the closure, given the target's query.
     *
     * @param  Closure(JournalBuilder<NumberGroup>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<NumberGroup>
     */
    public static function modelClass(): string
    {
        return NumberGroup::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(NumberGroup::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(NumberGroup::class);
    }

    /**
     * @param  Closure(JournalBuilder<NumberGroup>): NumberGroup  $read
     * @return NumberGroupResolver<NumberGroup>&RecordResolver<NumberGroup>
     */
    protected static function makeRecord(Closure $read): NumberGroupResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends NumberGroupResolver<NumberGroup>
             *
             * @implements RecordResolver<NumberGroup>
             */
            class extends NumberGroupResolver implements RecordResolver
            {
                final public function resolve(): NumberGroup
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NumberGroup>): Option<NumberGroup>  $read
     * @return NumberGroupResolver<Option<NumberGroup>>&OptionResolver<NumberGroup>
     */
    protected static function makeOption(Closure $read): NumberGroupResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends NumberGroupResolver<Option<NumberGroup>>
             *
             * @implements OptionResolver<NumberGroup>
             */
            class extends NumberGroupResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NumberGroup>): Collection<int, NumberGroup>  $read
     * @return NumberGroupResolver<Collection<int, NumberGroup>>&CollectionResolver<NumberGroup>
     */
    protected static function makeCollection(Closure $read): NumberGroupResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends NumberGroupResolver<Collection<int, NumberGroup>>
             *
             * @implements CollectionResolver<NumberGroup>
             */
            class extends NumberGroupResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NumberGroup>): LengthAwarePaginator<int, NumberGroup>  $read
     * @return NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>>&PaginatorResolver<NumberGroup>
     */
    protected static function makePaginator(Closure $read): NumberGroupResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>>
             *
             * @implements PaginatorResolver<NumberGroup>
             */
            class extends NumberGroupResolver implements PaginatorResolver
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
        $query = $this->readQuery(NumberGroup::query());

        return $this->readFrom($query);
    }
}
