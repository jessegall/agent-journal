<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ProcessEvent;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ProcessEventResolver;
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
 * The standard makers of ProcessEventResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProcessEvent>
 *
 * @phpstan-type ProcessEventRecordResult ProcessEventResolver<ProcessEvent>&RecordResolver<ProcessEvent>
 * @phpstan-type ProcessEventOptionResult ProcessEventResolver<Option<ProcessEvent>>&OptionResolver<ProcessEvent>
 * @phpstan-type ProcessEventCollectionResult ProcessEventResolver<Collection<int, ProcessEvent>>&CollectionResolver<ProcessEvent>
 * @phpstan-type ProcessEventPaginatorResult ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>>&PaginatorResolver<ProcessEvent>
 */
trait ProcessEventResolverMakers
{
    /**
     * @use ResolvesRecords<ProcessEvent, ProcessEventRecordResult, ProcessEventOptionResult, ProcessEventCollectionResult, ProcessEventPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>
     */
    protected static function scopeOneById(string $id): ProcessEventResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>
     */
    protected static function scopeOptionalById(string $id): ProcessEventResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>
     */
    protected static function scopeManyById(string ...$ids): ProcessEventResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProcessEventResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>
     */
    public static function oneInScope(callable|RecordScope $scope): ProcessEventResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProcessEventResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>
     */
    public static function manyInScope(callable|RecordScope $scope): ProcessEventResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProcessEventResolver&PaginatorResolver {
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
     * A resolver of ProcessEvent records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProcessEvent>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProcessEvent>
     */
    public static function modelClass(): string
    {
        return ProcessEvent::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProcessEvent::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProcessEvent::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): ProcessEvent  $read
     * @return ProcessEventResolver<ProcessEvent>&RecordResolver<ProcessEvent>
     */
    protected static function makeRecord(Closure $read): ProcessEventResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProcessEventResolver<ProcessEvent>
             *
             * @implements RecordResolver<ProcessEvent>
             */
            class extends ProcessEventResolver implements RecordResolver
            {
                final public function resolve(): ProcessEvent
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): Option<ProcessEvent>  $read
     * @return ProcessEventResolver<Option<ProcessEvent>>&OptionResolver<ProcessEvent>
     */
    protected static function makeOption(Closure $read): ProcessEventResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProcessEventResolver<Option<ProcessEvent>>
             *
             * @implements OptionResolver<ProcessEvent>
             */
            class extends ProcessEventResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): Collection<int, ProcessEvent>  $read
     * @return ProcessEventResolver<Collection<int, ProcessEvent>>&CollectionResolver<ProcessEvent>
     */
    protected static function makeCollection(Closure $read): ProcessEventResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProcessEventResolver<Collection<int, ProcessEvent>>
             *
             * @implements CollectionResolver<ProcessEvent>
             */
            class extends ProcessEventResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): LengthAwarePaginator<int, ProcessEvent>  $read
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>>&PaginatorResolver<ProcessEvent>
     */
    protected static function makePaginator(Closure $read): ProcessEventResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>>
             *
             * @implements PaginatorResolver<ProcessEvent>
             */
            class extends ProcessEventResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProcessEvent::query());

        return $this->readFrom($query);
    }
}
