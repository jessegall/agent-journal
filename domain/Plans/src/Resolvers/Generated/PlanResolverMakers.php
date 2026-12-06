<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Generated;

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
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PlanResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Plan>
 *
 * @phpstan-type PlanRecordResult PlanResolver<Plan>&RecordResolver<Plan>
 * @phpstan-type PlanOptionResult PlanResolver<Option<Plan>>&OptionResolver<Plan>
 * @phpstan-type PlanCollectionResult PlanResolver<Collection<int, Plan>>&CollectionResolver<Plan>
 * @phpstan-type PlanPaginatorResult PlanResolver<LengthAwarePaginator<int, Plan>>&PaginatorResolver<Plan>
 */
trait PlanResolverMakers
{
    /**
     * @use ResolvesRecords<Plan, PlanRecordResult, PlanOptionResult, PlanCollectionResult, PlanPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PlanResolver<Plan> & RecordResolver<Plan>
     */
    protected static function scopeOneById(string $id): PlanResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PlanResolver<Option<Plan>> & OptionResolver<Plan>
     */
    protected static function scopeOptionalById(string $id): PlanResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>
     */
    protected static function scopeManyById(string ...$ids): PlanResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PlanResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Plan>): mixed) | RecordScope<Plan>  $scope
     * @return PlanResolver<Plan> & RecordResolver<Plan>
     */
    public static function oneInScope(callable|RecordScope $scope): PlanResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Plan>): mixed) | RecordScope<Plan>  $scope
     * @return PlanResolver<Option<Plan>> & OptionResolver<Plan>
     */
    public static function optionalInScope(callable|RecordScope $scope): PlanResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Plan>): mixed) | RecordScope<Plan>  $scope
     * @return PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>
     */
    public static function manyInScope(callable|RecordScope $scope): PlanResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Plan>): mixed) | RecordScope<Plan>  $scope
     * @return PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PlanResolver&PaginatorResolver {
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
     * A resolver of Plan records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Plan>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Plan>
     */
    public static function modelClass(): string
    {
        return Plan::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Plan::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Plan::class);
    }

    /**
     * @param  Closure(JournalBuilder<Plan>): Plan  $read
     * @return PlanResolver<Plan>&RecordResolver<Plan>
     */
    protected static function makeRecord(Closure $read): PlanResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PlanResolver<Plan>
             *
             * @implements RecordResolver<Plan>
             */
            class extends PlanResolver implements RecordResolver
            {
                final public function resolve(): Plan
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Plan>): Option<Plan>  $read
     * @return PlanResolver<Option<Plan>>&OptionResolver<Plan>
     */
    protected static function makeOption(Closure $read): PlanResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PlanResolver<Option<Plan>>
             *
             * @implements OptionResolver<Plan>
             */
            class extends PlanResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Plan>): Collection<int, Plan>  $read
     * @return PlanResolver<Collection<int, Plan>>&CollectionResolver<Plan>
     */
    protected static function makeCollection(Closure $read): PlanResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PlanResolver<Collection<int, Plan>>
             *
             * @implements CollectionResolver<Plan>
             */
            class extends PlanResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Plan>): LengthAwarePaginator<int, Plan>  $read
     * @return PlanResolver<LengthAwarePaginator<int, Plan>>&PaginatorResolver<Plan>
     */
    protected static function makePaginator(Closure $read): PlanResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PlanResolver<LengthAwarePaginator<int, Plan>>
             *
             * @implements PaginatorResolver<Plan>
             */
            class extends PlanResolver implements PaginatorResolver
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
        $query = $this->readQuery(Plan::query());

        return $this->readFrom($query);
    }
}
