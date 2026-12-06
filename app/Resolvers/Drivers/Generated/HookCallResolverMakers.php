<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers\Generated;

use App\Drivers\Models\HookCall;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Drivers\HookCallResolver;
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
 * The standard makers of HookCallResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<HookCall>
 *
 * @phpstan-type HookCallRecordResult HookCallResolver<HookCall>&RecordResolver<HookCall>
 * @phpstan-type HookCallOptionResult HookCallResolver<Option<HookCall>>&OptionResolver<HookCall>
 * @phpstan-type HookCallCollectionResult HookCallResolver<Collection<int, HookCall>>&CollectionResolver<HookCall>
 * @phpstan-type HookCallPaginatorResult HookCallResolver<LengthAwarePaginator<int, HookCall>>&PaginatorResolver<HookCall>
 */
trait HookCallResolverMakers
{
    /**
     * @use ResolvesRecords<HookCall, HookCallRecordResult, HookCallOptionResult, HookCallCollectionResult, HookCallPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return HookCallResolver<HookCall> & RecordResolver<HookCall>
     */
    protected static function scopeOneById(string $id): HookCallResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>
     */
    protected static function scopeOptionalById(string $id): HookCallResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>
     */
    protected static function scopeManyById(string ...$ids): HookCallResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): HookCallResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<HookCall>): mixed) | RecordScope<HookCall>  $scope
     * @return HookCallResolver<HookCall> & RecordResolver<HookCall>
     */
    public static function oneInScope(callable|RecordScope $scope): HookCallResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HookCall>): mixed) | RecordScope<HookCall>  $scope
     * @return HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>
     */
    public static function optionalInScope(callable|RecordScope $scope): HookCallResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HookCall>): mixed) | RecordScope<HookCall>  $scope
     * @return HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>
     */
    public static function manyInScope(callable|RecordScope $scope): HookCallResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HookCall>): mixed) | RecordScope<HookCall>  $scope
     * @return HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): HookCallResolver&PaginatorResolver {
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
     * A resolver of HookCall records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<HookCall>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<HookCall>
     */
    public static function modelClass(): string
    {
        return HookCall::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(HookCall::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(HookCall::class);
    }

    /**
     * @param  Closure(JournalBuilder<HookCall>): HookCall  $read
     * @return HookCallResolver<HookCall>&RecordResolver<HookCall>
     */
    protected static function makeRecord(Closure $read): HookCallResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends HookCallResolver<HookCall>
             *
             * @implements RecordResolver<HookCall>
             */
            class extends HookCallResolver implements RecordResolver
            {
                final public function resolve(): HookCall
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HookCall>): Option<HookCall>  $read
     * @return HookCallResolver<Option<HookCall>>&OptionResolver<HookCall>
     */
    protected static function makeOption(Closure $read): HookCallResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends HookCallResolver<Option<HookCall>>
             *
             * @implements OptionResolver<HookCall>
             */
            class extends HookCallResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HookCall>): Collection<int, HookCall>  $read
     * @return HookCallResolver<Collection<int, HookCall>>&CollectionResolver<HookCall>
     */
    protected static function makeCollection(Closure $read): HookCallResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends HookCallResolver<Collection<int, HookCall>>
             *
             * @implements CollectionResolver<HookCall>
             */
            class extends HookCallResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HookCall>): LengthAwarePaginator<int, HookCall>  $read
     * @return HookCallResolver<LengthAwarePaginator<int, HookCall>>&PaginatorResolver<HookCall>
     */
    protected static function makePaginator(Closure $read): HookCallResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends HookCallResolver<LengthAwarePaginator<int, HookCall>>
             *
             * @implements PaginatorResolver<HookCall>
             */
            class extends HookCallResolver implements PaginatorResolver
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
        $query = $this->readQuery(HookCall::query());

        return $this->readFrom($query);
    }
}
