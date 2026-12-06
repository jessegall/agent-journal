<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ProcessRun;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ProcessRunResolver;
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
 * The standard makers of ProcessRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProcessRun>
 *
 * @phpstan-type ProcessRunRecordResult ProcessRunResolver<ProcessRun>&RecordResolver<ProcessRun>
 * @phpstan-type ProcessRunOptionResult ProcessRunResolver<Option<ProcessRun>>&OptionResolver<ProcessRun>
 * @phpstan-type ProcessRunCollectionResult ProcessRunResolver<Collection<int, ProcessRun>>&CollectionResolver<ProcessRun>
 * @phpstan-type ProcessRunPaginatorResult ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>>&PaginatorResolver<ProcessRun>
 */
trait ProcessRunResolverMakers
{
    /**
     * @use ResolvesRecords<ProcessRun, ProcessRunRecordResult, ProcessRunOptionResult, ProcessRunCollectionResult, ProcessRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>
     */
    protected static function scopeOneById(string $id): ProcessRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>
     */
    protected static function scopeOptionalById(string $id): ProcessRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>
     */
    protected static function scopeManyById(string ...$ids): ProcessRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProcessRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessRun>): mixed) | RecordScope<ProcessRun>  $scope
     * @return ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>
     */
    public static function oneInScope(callable|RecordScope $scope): ProcessRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessRun>): mixed) | RecordScope<ProcessRun>  $scope
     * @return ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProcessRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessRun>): mixed) | RecordScope<ProcessRun>  $scope
     * @return ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>
     */
    public static function manyInScope(callable|RecordScope $scope): ProcessRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessRun>): mixed) | RecordScope<ProcessRun>  $scope
     * @return ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProcessRunResolver&PaginatorResolver {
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
     * A resolver of ProcessRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProcessRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProcessRun>
     */
    public static function modelClass(): string
    {
        return ProcessRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProcessRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProcessRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessRun>): ProcessRun  $read
     * @return ProcessRunResolver<ProcessRun>&RecordResolver<ProcessRun>
     */
    protected static function makeRecord(Closure $read): ProcessRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProcessRunResolver<ProcessRun>
             *
             * @implements RecordResolver<ProcessRun>
             */
            class extends ProcessRunResolver implements RecordResolver
            {
                final public function resolve(): ProcessRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessRun>): Option<ProcessRun>  $read
     * @return ProcessRunResolver<Option<ProcessRun>>&OptionResolver<ProcessRun>
     */
    protected static function makeOption(Closure $read): ProcessRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProcessRunResolver<Option<ProcessRun>>
             *
             * @implements OptionResolver<ProcessRun>
             */
            class extends ProcessRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessRun>): Collection<int, ProcessRun>  $read
     * @return ProcessRunResolver<Collection<int, ProcessRun>>&CollectionResolver<ProcessRun>
     */
    protected static function makeCollection(Closure $read): ProcessRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProcessRunResolver<Collection<int, ProcessRun>>
             *
             * @implements CollectionResolver<ProcessRun>
             */
            class extends ProcessRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessRun>): LengthAwarePaginator<int, ProcessRun>  $read
     * @return ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>>&PaginatorResolver<ProcessRun>
     */
    protected static function makePaginator(Closure $read): ProcessRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>>
             *
             * @implements PaginatorResolver<ProcessRun>
             */
            class extends ProcessRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProcessRun::query());

        return $this->readFrom($query);
    }
}
