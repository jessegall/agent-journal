<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ReaderRevision;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ReaderRevisionResolver;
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
 * The standard makers of ReaderRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ReaderRevision>
 *
 * @phpstan-type ReaderRevisionRecordResult ReaderRevisionResolver<ReaderRevision>&RecordResolver<ReaderRevision>
 * @phpstan-type ReaderRevisionOptionResult ReaderRevisionResolver<Option<ReaderRevision>>&OptionResolver<ReaderRevision>
 * @phpstan-type ReaderRevisionCollectionResult ReaderRevisionResolver<Collection<int, ReaderRevision>>&CollectionResolver<ReaderRevision>
 * @phpstan-type ReaderRevisionPaginatorResult ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>>&PaginatorResolver<ReaderRevision>
 */
trait ReaderRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<ReaderRevision, ReaderRevisionRecordResult, ReaderRevisionOptionResult, ReaderRevisionCollectionResult, ReaderRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ReaderRevisionResolver<ReaderRevision> & RecordResolver<ReaderRevision>
     */
    protected static function scopeOneById(string $id): ReaderRevisionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReaderRevisionResolver<Option<ReaderRevision>> & OptionResolver<ReaderRevision>
     */
    protected static function scopeOptionalById(string $id): ReaderRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReaderRevisionResolver<Collection<int, ReaderRevision>> & CollectionResolver<ReaderRevision>
     */
    protected static function scopeManyById(string ...$ids): ReaderRevisionResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>> & PaginatorResolver<ReaderRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ReaderRevisionResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderRevision>): mixed) | RecordScope<ReaderRevision>  $scope
     * @return ReaderRevisionResolver<ReaderRevision> & RecordResolver<ReaderRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): ReaderRevisionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderRevision>): mixed) | RecordScope<ReaderRevision>  $scope
     * @return ReaderRevisionResolver<Option<ReaderRevision>> & OptionResolver<ReaderRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): ReaderRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderRevision>): mixed) | RecordScope<ReaderRevision>  $scope
     * @return ReaderRevisionResolver<Collection<int, ReaderRevision>> & CollectionResolver<ReaderRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): ReaderRevisionResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderRevision>): mixed) | RecordScope<ReaderRevision>  $scope
     * @return ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>> & PaginatorResolver<ReaderRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ReaderRevisionResolver&PaginatorResolver {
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
     * A resolver of ReaderRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ReaderRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ReaderRevision>
     */
    public static function modelClass(): string
    {
        return ReaderRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ReaderRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ReaderRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderRevision>): ReaderRevision  $read
     * @return ReaderRevisionResolver<ReaderRevision>&RecordResolver<ReaderRevision>
     */
    protected static function makeRecord(Closure $read): ReaderRevisionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ReaderRevisionResolver<ReaderRevision>
             *
             * @implements RecordResolver<ReaderRevision>
             */
            class extends ReaderRevisionResolver implements RecordResolver
            {
                final public function resolve(): ReaderRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderRevision>): Option<ReaderRevision>  $read
     * @return ReaderRevisionResolver<Option<ReaderRevision>>&OptionResolver<ReaderRevision>
     */
    protected static function makeOption(Closure $read): ReaderRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ReaderRevisionResolver<Option<ReaderRevision>>
             *
             * @implements OptionResolver<ReaderRevision>
             */
            class extends ReaderRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderRevision>): Collection<int, ReaderRevision>  $read
     * @return ReaderRevisionResolver<Collection<int, ReaderRevision>>&CollectionResolver<ReaderRevision>
     */
    protected static function makeCollection(Closure $read): ReaderRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ReaderRevisionResolver<Collection<int, ReaderRevision>>
             *
             * @implements CollectionResolver<ReaderRevision>
             */
            class extends ReaderRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderRevision>): LengthAwarePaginator<int, ReaderRevision>  $read
     * @return ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>>&PaginatorResolver<ReaderRevision>
     */
    protected static function makePaginator(Closure $read): ReaderRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>>
             *
             * @implements PaginatorResolver<ReaderRevision>
             */
            class extends ReaderRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(ReaderRevision::query());

        return $this->readFrom($query);
    }
}
