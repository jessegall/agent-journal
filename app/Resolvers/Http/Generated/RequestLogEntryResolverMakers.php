<?php

declare(strict_types=1);

namespace App\Resolvers\Http\Generated;

use App\Http\Models\RequestLogEntry;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Http\RequestLogEntryResolver;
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
 * The standard makers of RequestLogEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RequestLogEntry>
 *
 * @phpstan-type RequestLogEntryRecordResult RequestLogEntryResolver<RequestLogEntry>&RecordResolver<RequestLogEntry>
 * @phpstan-type RequestLogEntryOptionResult RequestLogEntryResolver<Option<RequestLogEntry>>&OptionResolver<RequestLogEntry>
 * @phpstan-type RequestLogEntryCollectionResult RequestLogEntryResolver<Collection<int, RequestLogEntry>>&CollectionResolver<RequestLogEntry>
 * @phpstan-type RequestLogEntryPaginatorResult RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>>&PaginatorResolver<RequestLogEntry>
 */
trait RequestLogEntryResolverMakers
{
    /**
     * @use ResolvesRecords<RequestLogEntry, RequestLogEntryRecordResult, RequestLogEntryOptionResult, RequestLogEntryCollectionResult, RequestLogEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>
     */
    protected static function scopeOneById(string $id): RequestLogEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>
     */
    protected static function scopeOptionalById(string $id): RequestLogEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>
     */
    protected static function scopeManyById(string ...$ids): RequestLogEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RequestLogEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<RequestLogEntry>): mixed) | RecordScope<RequestLogEntry>  $scope
     * @return RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): RequestLogEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RequestLogEntry>): mixed) | RecordScope<RequestLogEntry>  $scope
     * @return RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): RequestLogEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RequestLogEntry>): mixed) | RecordScope<RequestLogEntry>  $scope
     * @return RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): RequestLogEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RequestLogEntry>): mixed) | RecordScope<RequestLogEntry>  $scope
     * @return RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RequestLogEntryResolver&PaginatorResolver {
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
     * A resolver of RequestLogEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RequestLogEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RequestLogEntry>
     */
    public static function modelClass(): string
    {
        return RequestLogEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RequestLogEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RequestLogEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<RequestLogEntry>): RequestLogEntry  $read
     * @return RequestLogEntryResolver<RequestLogEntry>&RecordResolver<RequestLogEntry>
     */
    protected static function makeRecord(Closure $read): RequestLogEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RequestLogEntryResolver<RequestLogEntry>
             *
             * @implements RecordResolver<RequestLogEntry>
             */
            class extends RequestLogEntryResolver implements RecordResolver
            {
                final public function resolve(): RequestLogEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RequestLogEntry>): Option<RequestLogEntry>  $read
     * @return RequestLogEntryResolver<Option<RequestLogEntry>>&OptionResolver<RequestLogEntry>
     */
    protected static function makeOption(Closure $read): RequestLogEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RequestLogEntryResolver<Option<RequestLogEntry>>
             *
             * @implements OptionResolver<RequestLogEntry>
             */
            class extends RequestLogEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RequestLogEntry>): Collection<int, RequestLogEntry>  $read
     * @return RequestLogEntryResolver<Collection<int, RequestLogEntry>>&CollectionResolver<RequestLogEntry>
     */
    protected static function makeCollection(Closure $read): RequestLogEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RequestLogEntryResolver<Collection<int, RequestLogEntry>>
             *
             * @implements CollectionResolver<RequestLogEntry>
             */
            class extends RequestLogEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RequestLogEntry>): LengthAwarePaginator<int, RequestLogEntry>  $read
     * @return RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>>&PaginatorResolver<RequestLogEntry>
     */
    protected static function makePaginator(Closure $read): RequestLogEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>>
             *
             * @implements PaginatorResolver<RequestLogEntry>
             */
            class extends RequestLogEntryResolver implements PaginatorResolver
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
        $query = $this->readQuery(RequestLogEntry::query());

        return $this->readFrom($query);
    }
}
