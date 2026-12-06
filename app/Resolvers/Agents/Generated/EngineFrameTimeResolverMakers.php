<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\EngineFrameTime;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\EngineFrameTimeResolver;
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
 * The standard makers of EngineFrameTimeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<EngineFrameTime>
 *
 * @phpstan-type EngineFrameTimeRecordResult EngineFrameTimeResolver<EngineFrameTime>&RecordResolver<EngineFrameTime>
 * @phpstan-type EngineFrameTimeOptionResult EngineFrameTimeResolver<Option<EngineFrameTime>>&OptionResolver<EngineFrameTime>
 * @phpstan-type EngineFrameTimeCollectionResult EngineFrameTimeResolver<Collection<int, EngineFrameTime>>&CollectionResolver<EngineFrameTime>
 * @phpstan-type EngineFrameTimePaginatorResult EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>>&PaginatorResolver<EngineFrameTime>
 */
trait EngineFrameTimeResolverMakers
{
    /**
     * @use ResolvesRecords<EngineFrameTime, EngineFrameTimeRecordResult, EngineFrameTimeOptionResult, EngineFrameTimeCollectionResult, EngineFrameTimePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return EngineFrameTimeResolver<EngineFrameTime> & RecordResolver<EngineFrameTime>
     */
    protected static function scopeOneById(string $id): EngineFrameTimeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EngineFrameTimeResolver<Option<EngineFrameTime>> & OptionResolver<EngineFrameTime>
     */
    protected static function scopeOptionalById(string $id): EngineFrameTimeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EngineFrameTimeResolver<Collection<int, EngineFrameTime>> & CollectionResolver<EngineFrameTime>
     */
    protected static function scopeManyById(string ...$ids): EngineFrameTimeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>> & PaginatorResolver<EngineFrameTime>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): EngineFrameTimeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<EngineFrameTime>): mixed) | RecordScope<EngineFrameTime>  $scope
     * @return EngineFrameTimeResolver<EngineFrameTime> & RecordResolver<EngineFrameTime>
     */
    public static function oneInScope(callable|RecordScope $scope): EngineFrameTimeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EngineFrameTime>): mixed) | RecordScope<EngineFrameTime>  $scope
     * @return EngineFrameTimeResolver<Option<EngineFrameTime>> & OptionResolver<EngineFrameTime>
     */
    public static function optionalInScope(callable|RecordScope $scope): EngineFrameTimeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EngineFrameTime>): mixed) | RecordScope<EngineFrameTime>  $scope
     * @return EngineFrameTimeResolver<Collection<int, EngineFrameTime>> & CollectionResolver<EngineFrameTime>
     */
    public static function manyInScope(callable|RecordScope $scope): EngineFrameTimeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EngineFrameTime>): mixed) | RecordScope<EngineFrameTime>  $scope
     * @return EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>> & PaginatorResolver<EngineFrameTime>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): EngineFrameTimeResolver&PaginatorResolver {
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
     * A resolver of EngineFrameTime records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<EngineFrameTime>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<EngineFrameTime>
     */
    public static function modelClass(): string
    {
        return EngineFrameTime::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(EngineFrameTime::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(EngineFrameTime::class);
    }

    /**
     * @param  Closure(JournalBuilder<EngineFrameTime>): EngineFrameTime  $read
     * @return EngineFrameTimeResolver<EngineFrameTime>&RecordResolver<EngineFrameTime>
     */
    protected static function makeRecord(Closure $read): EngineFrameTimeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends EngineFrameTimeResolver<EngineFrameTime>
             *
             * @implements RecordResolver<EngineFrameTime>
             */
            class extends EngineFrameTimeResolver implements RecordResolver
            {
                final public function resolve(): EngineFrameTime
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EngineFrameTime>): Option<EngineFrameTime>  $read
     * @return EngineFrameTimeResolver<Option<EngineFrameTime>>&OptionResolver<EngineFrameTime>
     */
    protected static function makeOption(Closure $read): EngineFrameTimeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends EngineFrameTimeResolver<Option<EngineFrameTime>>
             *
             * @implements OptionResolver<EngineFrameTime>
             */
            class extends EngineFrameTimeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EngineFrameTime>): Collection<int, EngineFrameTime>  $read
     * @return EngineFrameTimeResolver<Collection<int, EngineFrameTime>>&CollectionResolver<EngineFrameTime>
     */
    protected static function makeCollection(Closure $read): EngineFrameTimeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends EngineFrameTimeResolver<Collection<int, EngineFrameTime>>
             *
             * @implements CollectionResolver<EngineFrameTime>
             */
            class extends EngineFrameTimeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EngineFrameTime>): LengthAwarePaginator<int, EngineFrameTime>  $read
     * @return EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>>&PaginatorResolver<EngineFrameTime>
     */
    protected static function makePaginator(Closure $read): EngineFrameTimeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>>
             *
             * @implements PaginatorResolver<EngineFrameTime>
             */
            class extends EngineFrameTimeResolver implements PaginatorResolver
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
        $query = $this->readQuery(EngineFrameTime::query());

        return $this->readFrom($query);
    }
}
