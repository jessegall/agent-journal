<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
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
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of SequenceRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SequenceRun>
 *
 * @phpstan-type SequenceRunRecordResult SequenceRunResolver<SequenceRun>&RecordResolver<SequenceRun>
 * @phpstan-type SequenceRunOptionResult SequenceRunResolver<Option<SequenceRun>>&OptionResolver<SequenceRun>
 * @phpstan-type SequenceRunCollectionResult SequenceRunResolver<Collection<int, SequenceRun>>&CollectionResolver<SequenceRun>
 * @phpstan-type SequenceRunPaginatorResult SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>>&PaginatorResolver<SequenceRun>
 */
trait SequenceRunResolverMakers
{
    /**
     * @use ResolvesRecords<SequenceRun, SequenceRunRecordResult, SequenceRunOptionResult, SequenceRunCollectionResult, SequenceRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    protected static function scopeOneById(string $id): SequenceRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>
     */
    protected static function scopeOptionalById(string $id): SequenceRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>
     */
    protected static function scopeManyById(string ...$ids): SequenceRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SequenceRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SequenceRun>): mixed) | RecordScope<SequenceRun>  $scope
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    public static function oneInScope(callable|RecordScope $scope): SequenceRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SequenceRun>): mixed) | RecordScope<SequenceRun>  $scope
     * @return SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): SequenceRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SequenceRun>): mixed) | RecordScope<SequenceRun>  $scope
     * @return SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>
     */
    public static function manyInScope(callable|RecordScope $scope): SequenceRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SequenceRun>): mixed) | RecordScope<SequenceRun>  $scope
     * @return SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SequenceRunResolver&PaginatorResolver {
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
     * A resolver of SequenceRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SequenceRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SequenceRun>
     */
    public static function modelClass(): string
    {
        return SequenceRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SequenceRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SequenceRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<SequenceRun>): SequenceRun  $read
     * @return SequenceRunResolver<SequenceRun>&RecordResolver<SequenceRun>
     */
    protected static function makeRecord(Closure $read): SequenceRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SequenceRunResolver<SequenceRun>
             *
             * @implements RecordResolver<SequenceRun>
             */
            class extends SequenceRunResolver implements RecordResolver
            {
                final public function resolve(): SequenceRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SequenceRun>): Option<SequenceRun>  $read
     * @return SequenceRunResolver<Option<SequenceRun>>&OptionResolver<SequenceRun>
     */
    protected static function makeOption(Closure $read): SequenceRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SequenceRunResolver<Option<SequenceRun>>
             *
             * @implements OptionResolver<SequenceRun>
             */
            class extends SequenceRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SequenceRun>): Collection<int, SequenceRun>  $read
     * @return SequenceRunResolver<Collection<int, SequenceRun>>&CollectionResolver<SequenceRun>
     */
    protected static function makeCollection(Closure $read): SequenceRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SequenceRunResolver<Collection<int, SequenceRun>>
             *
             * @implements CollectionResolver<SequenceRun>
             */
            class extends SequenceRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SequenceRun>): LengthAwarePaginator<int, SequenceRun>  $read
     * @return SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>>&PaginatorResolver<SequenceRun>
     */
    protected static function makePaginator(Closure $read): SequenceRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>>
             *
             * @implements PaginatorResolver<SequenceRun>
             */
            class extends SequenceRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(SequenceRun::query());

        return $this->readFrom($query);
    }
}
