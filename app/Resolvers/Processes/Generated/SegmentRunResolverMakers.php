<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\SegmentRun;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\SegmentRunResolver;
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
 * The standard makers of SegmentRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SegmentRun>
 *
 * @phpstan-type SegmentRunRecordResult SegmentRunResolver<SegmentRun>&RecordResolver<SegmentRun>
 * @phpstan-type SegmentRunOptionResult SegmentRunResolver<Option<SegmentRun>>&OptionResolver<SegmentRun>
 * @phpstan-type SegmentRunCollectionResult SegmentRunResolver<Collection<int, SegmentRun>>&CollectionResolver<SegmentRun>
 * @phpstan-type SegmentRunPaginatorResult SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>>&PaginatorResolver<SegmentRun>
 */
trait SegmentRunResolverMakers
{
    /**
     * @use ResolvesRecords<SegmentRun, SegmentRunRecordResult, SegmentRunOptionResult, SegmentRunCollectionResult, SegmentRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>
     */
    protected static function scopeOneById(string $id): SegmentRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>
     */
    protected static function scopeOptionalById(string $id): SegmentRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>
     */
    protected static function scopeManyById(string ...$ids): SegmentRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SegmentRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SegmentRun>): mixed) | RecordScope<SegmentRun>  $scope
     * @return SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>
     */
    public static function oneInScope(callable|RecordScope $scope): SegmentRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SegmentRun>): mixed) | RecordScope<SegmentRun>  $scope
     * @return SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): SegmentRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SegmentRun>): mixed) | RecordScope<SegmentRun>  $scope
     * @return SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>
     */
    public static function manyInScope(callable|RecordScope $scope): SegmentRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SegmentRun>): mixed) | RecordScope<SegmentRun>  $scope
     * @return SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SegmentRunResolver&PaginatorResolver {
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
     * A resolver of SegmentRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SegmentRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SegmentRun>
     */
    public static function modelClass(): string
    {
        return SegmentRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SegmentRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SegmentRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<SegmentRun>): SegmentRun  $read
     * @return SegmentRunResolver<SegmentRun>&RecordResolver<SegmentRun>
     */
    protected static function makeRecord(Closure $read): SegmentRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SegmentRunResolver<SegmentRun>
             *
             * @implements RecordResolver<SegmentRun>
             */
            class extends SegmentRunResolver implements RecordResolver
            {
                final public function resolve(): SegmentRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SegmentRun>): Option<SegmentRun>  $read
     * @return SegmentRunResolver<Option<SegmentRun>>&OptionResolver<SegmentRun>
     */
    protected static function makeOption(Closure $read): SegmentRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SegmentRunResolver<Option<SegmentRun>>
             *
             * @implements OptionResolver<SegmentRun>
             */
            class extends SegmentRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SegmentRun>): Collection<int, SegmentRun>  $read
     * @return SegmentRunResolver<Collection<int, SegmentRun>>&CollectionResolver<SegmentRun>
     */
    protected static function makeCollection(Closure $read): SegmentRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SegmentRunResolver<Collection<int, SegmentRun>>
             *
             * @implements CollectionResolver<SegmentRun>
             */
            class extends SegmentRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SegmentRun>): LengthAwarePaginator<int, SegmentRun>  $read
     * @return SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>>&PaginatorResolver<SegmentRun>
     */
    protected static function makePaginator(Closure $read): SegmentRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>>
             *
             * @implements PaginatorResolver<SegmentRun>
             */
            class extends SegmentRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(SegmentRun::query());

        return $this->readFrom($query);
    }
}
