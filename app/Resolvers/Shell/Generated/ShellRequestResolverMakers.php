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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>
     */
    protected static function scopeOptionalById(string $id): ShellRequestResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>
     */
    protected static function scopeManyById(string ...$ids): ShellRequestResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShellRequestResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>
     */
    public static function oneInScope(callable|RecordScope $scope): ShellRequestResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShellRequestResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>
     */
    public static function manyInScope(callable|RecordScope $scope): ShellRequestResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellRequest>): mixed) | RecordScope<ShellRequest>  $scope
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShellRequestResolver&PaginatorResolver {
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
     * The read is given the ShellRequest records the caller may read.
     *
     * @param  Closure(JournalBuilder<ShellRequest>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends ShellRequestResolver<ShellRequest>
             *
             * @implements RecordResolver<ShellRequest>
             */
            class($read) extends ShellRequestResolver implements RecordResolver
            {
                final public function resolve(): ShellRequest
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): Option<ShellRequest>  $read
     * @return ShellRequestResolver<Option<ShellRequest>>&OptionResolver<ShellRequest>
     */
    protected static function makeOption(Closure $read): ShellRequestResolver&OptionResolver
    {
        return new
            /**
             * @extends ShellRequestResolver<Option<ShellRequest>>
             *
             * @implements OptionResolver<ShellRequest>
             */
            class($read) extends ShellRequestResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): Collection<int, ShellRequest>  $read
     * @return ShellRequestResolver<Collection<int, ShellRequest>>&CollectionResolver<ShellRequest>
     */
    protected static function makeCollection(Closure $read): ShellRequestResolver&CollectionResolver
    {
        return new
            /**
             * @extends ShellRequestResolver<Collection<int, ShellRequest>>
             *
             * @implements CollectionResolver<ShellRequest>
             */
            class($read) extends ShellRequestResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShellRequest>): LengthAwarePaginator<int, ShellRequest>  $read
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>&PaginatorResolver<ShellRequest>
     */
    protected static function makePaginator(Closure $read): ShellRequestResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>
             *
             * @implements PaginatorResolver<ShellRequest>
             */
            class($read) extends ShellRequestResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ShellRequest::query());

        return ($this->read)($query);
    }
}
