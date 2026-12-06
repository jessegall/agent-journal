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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>
     */
    protected static function scopeOptionalById(string $id): ProcessEventResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>
     */
    protected static function scopeManyById(string ...$ids): ProcessEventResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProcessEventResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<ProcessEvent> & RecordResolver<ProcessEvent>
     */
    public static function oneInScope(callable|RecordScope $scope): ProcessEventResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<Option<ProcessEvent>> & OptionResolver<ProcessEvent>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProcessEventResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<Collection<int, ProcessEvent>> & CollectionResolver<ProcessEvent>
     */
    public static function manyInScope(callable|RecordScope $scope): ProcessEventResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessEvent>): mixed) | RecordScope<ProcessEvent>  $scope
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>> & PaginatorResolver<ProcessEvent>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProcessEventResolver&PaginatorResolver {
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
     * The read is given the ProcessEvent records the caller may read.
     *
     * @param  Closure(JournalBuilder<ProcessEvent>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends ProcessEventResolver<ProcessEvent>
             *
             * @implements RecordResolver<ProcessEvent>
             */
            class($read) extends ProcessEventResolver implements RecordResolver
            {
                final public function resolve(): ProcessEvent
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): Option<ProcessEvent>  $read
     * @return ProcessEventResolver<Option<ProcessEvent>>&OptionResolver<ProcessEvent>
     */
    protected static function makeOption(Closure $read): ProcessEventResolver&OptionResolver
    {
        return new
            /**
             * @extends ProcessEventResolver<Option<ProcessEvent>>
             *
             * @implements OptionResolver<ProcessEvent>
             */
            class($read) extends ProcessEventResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): Collection<int, ProcessEvent>  $read
     * @return ProcessEventResolver<Collection<int, ProcessEvent>>&CollectionResolver<ProcessEvent>
     */
    protected static function makeCollection(Closure $read): ProcessEventResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProcessEventResolver<Collection<int, ProcessEvent>>
             *
             * @implements CollectionResolver<ProcessEvent>
             */
            class($read) extends ProcessEventResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProcessEvent>): LengthAwarePaginator<int, ProcessEvent>  $read
     * @return ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>>&PaginatorResolver<ProcessEvent>
     */
    protected static function makePaginator(Closure $read): ProcessEventResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProcessEventResolver<LengthAwarePaginator<int, ProcessEvent>>
             *
             * @implements PaginatorResolver<ProcessEvent>
             */
            class($read) extends ProcessEventResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ProcessEvent::query());

        return ($this->read)($query);
    }
}
