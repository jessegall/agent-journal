<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ProcessOutput;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ProcessOutputResolver;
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
 * The standard makers of ProcessOutputResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProcessOutput>
 *
 * @phpstan-type ProcessOutputRecordResult ProcessOutputResolver<ProcessOutput>&RecordResolver<ProcessOutput>
 * @phpstan-type ProcessOutputOptionResult ProcessOutputResolver<Option<ProcessOutput>>&OptionResolver<ProcessOutput>
 * @phpstan-type ProcessOutputCollectionResult ProcessOutputResolver<Collection<int, ProcessOutput>>&CollectionResolver<ProcessOutput>
 * @phpstan-type ProcessOutputPaginatorResult ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>>&PaginatorResolver<ProcessOutput>
 */
trait ProcessOutputResolverMakers
{
    /**
     * @use ResolvesRecords<ProcessOutput, ProcessOutputRecordResult, ProcessOutputOptionResult, ProcessOutputCollectionResult, ProcessOutputPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>
     */
    protected static function scopeOneById(string $id): ProcessOutputResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>
     */
    protected static function scopeOptionalById(string $id): ProcessOutputResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>
     */
    protected static function scopeManyById(string ...$ids): ProcessOutputResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProcessOutputResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessOutput>): mixed) | RecordScope<ProcessOutput>  $scope
     * @return ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>
     */
    public static function oneInScope(callable|RecordScope $scope): ProcessOutputResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessOutput>): mixed) | RecordScope<ProcessOutput>  $scope
     * @return ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProcessOutputResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessOutput>): mixed) | RecordScope<ProcessOutput>  $scope
     * @return ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>
     */
    public static function manyInScope(callable|RecordScope $scope): ProcessOutputResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessOutput>): mixed) | RecordScope<ProcessOutput>  $scope
     * @return ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProcessOutputResolver&PaginatorResolver {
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
     * A resolver of ProcessOutput records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProcessOutput>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProcessOutput>
     */
    public static function modelClass(): string
    {
        return ProcessOutput::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProcessOutput::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProcessOutput::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessOutput>): ProcessOutput  $read
     * @return ProcessOutputResolver<ProcessOutput>&RecordResolver<ProcessOutput>
     */
    protected static function makeRecord(Closure $read): ProcessOutputResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProcessOutputResolver<ProcessOutput>
             *
             * @implements RecordResolver<ProcessOutput>
             */
            class extends ProcessOutputResolver implements RecordResolver
            {
                final public function resolve(): ProcessOutput
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessOutput>): Option<ProcessOutput>  $read
     * @return ProcessOutputResolver<Option<ProcessOutput>>&OptionResolver<ProcessOutput>
     */
    protected static function makeOption(Closure $read): ProcessOutputResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProcessOutputResolver<Option<ProcessOutput>>
             *
             * @implements OptionResolver<ProcessOutput>
             */
            class extends ProcessOutputResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessOutput>): Collection<int, ProcessOutput>  $read
     * @return ProcessOutputResolver<Collection<int, ProcessOutput>>&CollectionResolver<ProcessOutput>
     */
    protected static function makeCollection(Closure $read): ProcessOutputResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProcessOutputResolver<Collection<int, ProcessOutput>>
             *
             * @implements CollectionResolver<ProcessOutput>
             */
            class extends ProcessOutputResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessOutput>): LengthAwarePaginator<int, ProcessOutput>  $read
     * @return ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>>&PaginatorResolver<ProcessOutput>
     */
    protected static function makePaginator(Closure $read): ProcessOutputResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>>
             *
             * @implements PaginatorResolver<ProcessOutput>
             */
            class extends ProcessOutputResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProcessOutput::query());

        return $this->readFrom($query);
    }
}
