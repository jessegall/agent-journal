<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers\Generated;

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
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ReporterRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ReporterRun>
 *
 * @phpstan-type ReporterRunRecordResult ReporterRunResolver<ReporterRun>&RecordResolver<ReporterRun>
 * @phpstan-type ReporterRunOptionResult ReporterRunResolver<Option<ReporterRun>>&OptionResolver<ReporterRun>
 * @phpstan-type ReporterRunCollectionResult ReporterRunResolver<Collection<int, ReporterRun>>&CollectionResolver<ReporterRun>
 * @phpstan-type ReporterRunPaginatorResult ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>>&PaginatorResolver<ReporterRun>
 */
trait ReporterRunResolverMakers
{
    /**
     * @use ResolvesRecords<ReporterRun, ReporterRunRecordResult, ReporterRunOptionResult, ReporterRunCollectionResult, ReporterRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>
     */
    protected static function scopeOneById(string $id): ReporterRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>
     */
    protected static function scopeOptionalById(string $id): ReporterRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>
     */
    protected static function scopeManyById(string ...$ids): ReporterRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ReporterRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ReporterRun>): mixed) | RecordScope<ReporterRun>  $scope
     * @return ReporterRunResolver<ReporterRun> & RecordResolver<ReporterRun>
     */
    public static function oneInScope(callable|RecordScope $scope): ReporterRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReporterRun>): mixed) | RecordScope<ReporterRun>  $scope
     * @return ReporterRunResolver<Option<ReporterRun>> & OptionResolver<ReporterRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): ReporterRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReporterRun>): mixed) | RecordScope<ReporterRun>  $scope
     * @return ReporterRunResolver<Collection<int, ReporterRun>> & CollectionResolver<ReporterRun>
     */
    public static function manyInScope(callable|RecordScope $scope): ReporterRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReporterRun>): mixed) | RecordScope<ReporterRun>  $scope
     * @return ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>> & PaginatorResolver<ReporterRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ReporterRunResolver&PaginatorResolver {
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
     * A resolver of ReporterRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ReporterRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ReporterRun>
     */
    public static function modelClass(): string
    {
        return ReporterRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ReporterRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ReporterRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<ReporterRun>): ReporterRun  $read
     * @return ReporterRunResolver<ReporterRun>&RecordResolver<ReporterRun>
     */
    protected static function makeRecord(Closure $read): ReporterRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ReporterRunResolver<ReporterRun>
             *
             * @implements RecordResolver<ReporterRun>
             */
            class extends ReporterRunResolver implements RecordResolver
            {
                final public function resolve(): ReporterRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReporterRun>): Option<ReporterRun>  $read
     * @return ReporterRunResolver<Option<ReporterRun>>&OptionResolver<ReporterRun>
     */
    protected static function makeOption(Closure $read): ReporterRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ReporterRunResolver<Option<ReporterRun>>
             *
             * @implements OptionResolver<ReporterRun>
             */
            class extends ReporterRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReporterRun>): Collection<int, ReporterRun>  $read
     * @return ReporterRunResolver<Collection<int, ReporterRun>>&CollectionResolver<ReporterRun>
     */
    protected static function makeCollection(Closure $read): ReporterRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ReporterRunResolver<Collection<int, ReporterRun>>
             *
             * @implements CollectionResolver<ReporterRun>
             */
            class extends ReporterRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ReporterRun>): LengthAwarePaginator<int, ReporterRun>  $read
     * @return ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>>&PaginatorResolver<ReporterRun>
     */
    protected static function makePaginator(Closure $read): ReporterRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ReporterRunResolver<LengthAwarePaginator<int, ReporterRun>>
             *
             * @implements PaginatorResolver<ReporterRun>
             */
            class extends ReporterRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(ReporterRun::query());

        return $this->readFrom($query);
    }
}
