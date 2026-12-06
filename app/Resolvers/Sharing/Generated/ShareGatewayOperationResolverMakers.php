<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Models\ShareGatewayOperation;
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
 * The standard makers of ShareGatewayOperationResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareGatewayOperation>
 *
 * @phpstan-type ShareGatewayOperationRecordResult ShareGatewayOperationResolver<ShareGatewayOperation>&RecordResolver<ShareGatewayOperation>
 * @phpstan-type ShareGatewayOperationOptionResult ShareGatewayOperationResolver<Option<ShareGatewayOperation>>&OptionResolver<ShareGatewayOperation>
 * @phpstan-type ShareGatewayOperationCollectionResult ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>&CollectionResolver<ShareGatewayOperation>
 * @phpstan-type ShareGatewayOperationPaginatorResult ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>>&PaginatorResolver<ShareGatewayOperation>
 */
trait ShareGatewayOperationResolverMakers
{
    /**
     * @use ResolvesRecords<ShareGatewayOperation, ShareGatewayOperationRecordResult, ShareGatewayOperationOptionResult, ShareGatewayOperationCollectionResult, ShareGatewayOperationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>
     */
    protected static function scopeOneById(string $id): ShareGatewayOperationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>
     */
    protected static function scopeOptionalById(string $id): ShareGatewayOperationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>
     */
    protected static function scopeManyById(string ...$ids): ShareGatewayOperationResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareGatewayOperationResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayOperation>): mixed) | RecordScope<ShareGatewayOperation>  $scope
     * @return ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareGatewayOperationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayOperation>): mixed) | RecordScope<ShareGatewayOperation>  $scope
     * @return ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareGatewayOperationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayOperation>): mixed) | RecordScope<ShareGatewayOperation>  $scope
     * @return ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareGatewayOperationResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayOperation>): mixed) | RecordScope<ShareGatewayOperation>  $scope
     * @return ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareGatewayOperationResolver&PaginatorResolver {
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
     * A resolver of ShareGatewayOperation records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShareGatewayOperation>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShareGatewayOperation>
     */
    public static function modelClass(): string
    {
        return ShareGatewayOperation::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareGatewayOperation::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareGatewayOperation::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayOperation>): ShareGatewayOperation  $read
     * @return ShareGatewayOperationResolver<ShareGatewayOperation>&RecordResolver<ShareGatewayOperation>
     */
    protected static function makeRecord(Closure $read): ShareGatewayOperationResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayOperationResolver<ShareGatewayOperation>
             *
             * @implements RecordResolver<ShareGatewayOperation>
             */
            class extends ShareGatewayOperationResolver implements RecordResolver
            {
                final public function resolve(): ShareGatewayOperation
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayOperation>): Option<ShareGatewayOperation>  $read
     * @return ShareGatewayOperationResolver<Option<ShareGatewayOperation>>&OptionResolver<ShareGatewayOperation>
     */
    protected static function makeOption(Closure $read): ShareGatewayOperationResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayOperationResolver<Option<ShareGatewayOperation>>
             *
             * @implements OptionResolver<ShareGatewayOperation>
             */
            class extends ShareGatewayOperationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayOperation>): Collection<int, ShareGatewayOperation>  $read
     * @return ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>&CollectionResolver<ShareGatewayOperation>
     */
    protected static function makeCollection(Closure $read): ShareGatewayOperationResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>
             *
             * @implements CollectionResolver<ShareGatewayOperation>
             */
            class extends ShareGatewayOperationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayOperation>): LengthAwarePaginator<int, ShareGatewayOperation>  $read
     * @return ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>>&PaginatorResolver<ShareGatewayOperation>
     */
    protected static function makePaginator(Closure $read): ShareGatewayOperationResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>>
             *
             * @implements PaginatorResolver<ShareGatewayOperation>
             */
            class extends ShareGatewayOperationResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShareGatewayOperation::query());

        return $this->readFrom($query);
    }
}
