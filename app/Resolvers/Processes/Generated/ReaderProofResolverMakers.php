<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ReaderProof;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ReaderProofResolver;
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
 * The standard makers of ReaderProofResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ReaderProof>
 *
 * @phpstan-type ReaderProofRecordResult ReaderProofResolver<ReaderProof>&RecordResolver<ReaderProof>
 * @phpstan-type ReaderProofOptionResult ReaderProofResolver<Option<ReaderProof>>&OptionResolver<ReaderProof>
 * @phpstan-type ReaderProofCollectionResult ReaderProofResolver<Collection<int, ReaderProof>>&CollectionResolver<ReaderProof>
 * @phpstan-type ReaderProofPaginatorResult ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>>&PaginatorResolver<ReaderProof>
 */
trait ReaderProofResolverMakers
{
    /**
     * @use ResolvesRecords<ReaderProof, ReaderProofRecordResult, ReaderProofOptionResult, ReaderProofCollectionResult, ReaderProofPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ReaderProofResolver<ReaderProof> & RecordResolver<ReaderProof>
     */
    protected static function scopeOneById(string $id): ReaderProofResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReaderProofResolver<Option<ReaderProof>> & OptionResolver<ReaderProof>
     */
    protected static function scopeOptionalById(string $id): ReaderProofResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReaderProofResolver<Collection<int, ReaderProof>> & CollectionResolver<ReaderProof>
     */
    protected static function scopeManyById(string ...$ids): ReaderProofResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>> & PaginatorResolver<ReaderProof>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ReaderProofResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderProof>): mixed) | RecordScope<ReaderProof>  $scope
     * @return ReaderProofResolver<ReaderProof> & RecordResolver<ReaderProof>
     */
    public static function oneInScope(callable|RecordScope $scope): ReaderProofResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderProof>): mixed) | RecordScope<ReaderProof>  $scope
     * @return ReaderProofResolver<Option<ReaderProof>> & OptionResolver<ReaderProof>
     */
    public static function optionalInScope(callable|RecordScope $scope): ReaderProofResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderProof>): mixed) | RecordScope<ReaderProof>  $scope
     * @return ReaderProofResolver<Collection<int, ReaderProof>> & CollectionResolver<ReaderProof>
     */
    public static function manyInScope(callable|RecordScope $scope): ReaderProofResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderProof>): mixed) | RecordScope<ReaderProof>  $scope
     * @return ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>> & PaginatorResolver<ReaderProof>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ReaderProofResolver&PaginatorResolver {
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
     * A resolver of ReaderProof records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ReaderProof>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ReaderProof>
     */
    public static function modelClass(): string
    {
        return ReaderProof::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ReaderProof::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ReaderProof::class);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderProof>): ReaderProof  $read
     * @return ReaderProofResolver<ReaderProof>&RecordResolver<ReaderProof>
     */
    protected static function makeRecord(Closure $read): ReaderProofResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ReaderProofResolver<ReaderProof>
             *
             * @implements RecordResolver<ReaderProof>
             */
            class extends ReaderProofResolver implements RecordResolver
            {
                final public function resolve(): ReaderProof
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderProof>): Option<ReaderProof>  $read
     * @return ReaderProofResolver<Option<ReaderProof>>&OptionResolver<ReaderProof>
     */
    protected static function makeOption(Closure $read): ReaderProofResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ReaderProofResolver<Option<ReaderProof>>
             *
             * @implements OptionResolver<ReaderProof>
             */
            class extends ReaderProofResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderProof>): Collection<int, ReaderProof>  $read
     * @return ReaderProofResolver<Collection<int, ReaderProof>>&CollectionResolver<ReaderProof>
     */
    protected static function makeCollection(Closure $read): ReaderProofResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ReaderProofResolver<Collection<int, ReaderProof>>
             *
             * @implements CollectionResolver<ReaderProof>
             */
            class extends ReaderProofResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderProof>): LengthAwarePaginator<int, ReaderProof>  $read
     * @return ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>>&PaginatorResolver<ReaderProof>
     */
    protected static function makePaginator(Closure $read): ReaderProofResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>>
             *
             * @implements PaginatorResolver<ReaderProof>
             */
            class extends ReaderProofResolver implements PaginatorResolver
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
        $query = $this->readQuery(ReaderProof::query());

        return $this->readFrom($query);
    }
}
