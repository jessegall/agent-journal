<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\ShellRequest;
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
 * The standard makers of ShellRequestResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShellRequest>
 *
 * @phpstan-type ShellRequestRecordResult ShellRequestResolver<ShellRequest>&RecordResolver<ShellRequest>
 * @phpstan-type ShellRequestOptionResult ShellRequestResolver<Option<ShellRequest>>&OptionResolver<ShellRequest>
 * @phpstan-type ShellRequestCollectionResult ShellRequestResolver<Collection<int, ShellRequest>>&CollectionResolver<ShellRequest>
 * @phpstan-type ShellRequestPaginatorResult ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>&PaginatorResolver<ShellRequest>
 */
trait ShellRequestResolverMakers
{
    /**
     * @use ResolvesRecords<ShellRequest, ShellRequestRecordResult, ShellRequestOptionResult, ShellRequestCollectionResult, ShellRequestPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>
     */
    protected static function scopeOneById(string $id): ShellRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>
     */
    protected static function scopeOptionalById(string $id): ShellRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>
     */
    protected static function scopeManyById(string ...$ids): ShellRequestResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShellRequestResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>
     */
    public static function oneInScope(callable|RecordScope $scope): ShellRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShellRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>
     */
    public static function manyInScope(callable|RecordScope $scope): ShellRequestResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShellRequestResolver&PaginatorResolver {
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
     * A resolver of ShellRequest records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShellRequest>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShellRequest>
     */
    public static function modelClass(): string
    {
        return ShellRequest::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShellRequest::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShellRequest::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): ShellRequest  $read
     * @return ShellRequestResolver<ShellRequest>&RecordResolver<ShellRequest>
     */
    protected static function makeRecord(Closure $read): ShellRequestResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShellRequestResolver<ShellRequest>
             *
             * @implements RecordResolver<ShellRequest>
             */
            class extends ShellRequestResolver implements RecordResolver
            {
                final public function resolve(): ShellRequest
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): Option<ShellRequest>  $read
     * @return ShellRequestResolver<Option<ShellRequest>>&OptionResolver<ShellRequest>
     */
    protected static function makeOption(Closure $read): ShellRequestResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShellRequestResolver<Option<ShellRequest>>
             *
             * @implements OptionResolver<ShellRequest>
             */
            class extends ShellRequestResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): Collection<int, ShellRequest>  $read
     * @return ShellRequestResolver<Collection<int, ShellRequest>>&CollectionResolver<ShellRequest>
     */
    protected static function makeCollection(Closure $read): ShellRequestResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShellRequestResolver<Collection<int, ShellRequest>>
             *
             * @implements CollectionResolver<ShellRequest>
             */
            class extends ShellRequestResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): LengthAwarePaginator<int, ShellRequest>  $read
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>&PaginatorResolver<ShellRequest>
     */
    protected static function makePaginator(Closure $read): ShellRequestResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>
             *
             * @implements PaginatorResolver<ShellRequest>
             */
            class extends ShellRequestResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShellRequest::query());

        return $this->readFrom($query);
    }
}
