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
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PlanReviewEditionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PlanReviewEdition>
 *
 * @phpstan-type PlanReviewEditionRecordResult PlanReviewEditionResolver<PlanReviewEdition>&RecordResolver<PlanReviewEdition>
 * @phpstan-type PlanReviewEditionOptionResult PlanReviewEditionResolver<Option<PlanReviewEdition>>&OptionResolver<PlanReviewEdition>
 * @phpstan-type PlanReviewEditionCollectionResult PlanReviewEditionResolver<Collection<int, PlanReviewEdition>>&CollectionResolver<PlanReviewEdition>
 * @phpstan-type PlanReviewEditionPaginatorResult PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>>&PaginatorResolver<PlanReviewEdition>
 */
trait PlanReviewEditionResolverMakers
{
    /**
     * @use ResolvesRecords<PlanReviewEdition, PlanReviewEditionRecordResult, PlanReviewEditionOptionResult, PlanReviewEditionCollectionResult, PlanReviewEditionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>
     */
    protected static function scopeOneById(string $id): PlanReviewEditionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>
     */
    protected static function scopeOptionalById(string $id): PlanReviewEditionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>
     */
    protected static function scopeManyById(string ...$ids): PlanReviewEditionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PlanReviewEditionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<PlanReviewEdition>): mixed) | RecordScope<PlanReviewEdition>  $scope
     * @return PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>
     */
    public static function oneInScope(callable|RecordScope $scope): PlanReviewEditionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PlanReviewEdition>): mixed) | RecordScope<PlanReviewEdition>  $scope
     * @return PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>
     */
    public static function optionalInScope(callable|RecordScope $scope): PlanReviewEditionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PlanReviewEdition>): mixed) | RecordScope<PlanReviewEdition>  $scope
     * @return PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>
     */
    public static function manyInScope(callable|RecordScope $scope): PlanReviewEditionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PlanReviewEdition>): mixed) | RecordScope<PlanReviewEdition>  $scope
     * @return PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PlanReviewEditionResolver&PaginatorResolver {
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
     * The read is given the PlanReviewEdition records the caller may read.
     *
     * @param  Closure(JournalBuilder<PlanReviewEdition>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<PlanReviewEdition>
     */
    public static function modelClass(): string
    {
        return PlanReviewEdition::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PlanReviewEdition::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PlanReviewEdition::class);
    }

    /**
     * @param  Closure(JournalBuilder<PlanReviewEdition>): PlanReviewEdition  $read
     * @return PlanReviewEditionResolver<PlanReviewEdition>&RecordResolver<PlanReviewEdition>
     */
    protected static function makeRecord(Closure $read): PlanReviewEditionResolver&RecordResolver
    {
        return new
            /**
             * @extends PlanReviewEditionResolver<PlanReviewEdition>
             *
             * @implements RecordResolver<PlanReviewEdition>
             */
            class($read) extends PlanReviewEditionResolver implements RecordResolver
            {
                final public function resolve(): PlanReviewEdition
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PlanReviewEdition>): Option<PlanReviewEdition>  $read
     * @return PlanReviewEditionResolver<Option<PlanReviewEdition>>&OptionResolver<PlanReviewEdition>
     */
    protected static function makeOption(Closure $read): PlanReviewEditionResolver&OptionResolver
    {
        return new
            /**
             * @extends PlanReviewEditionResolver<Option<PlanReviewEdition>>
             *
             * @implements OptionResolver<PlanReviewEdition>
             */
            class($read) extends PlanReviewEditionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PlanReviewEdition>): Collection<int, PlanReviewEdition>  $read
     * @return PlanReviewEditionResolver<Collection<int, PlanReviewEdition>>&CollectionResolver<PlanReviewEdition>
     */
    protected static function makeCollection(Closure $read): PlanReviewEditionResolver&CollectionResolver
    {
        return new
            /**
             * @extends PlanReviewEditionResolver<Collection<int, PlanReviewEdition>>
             *
             * @implements CollectionResolver<PlanReviewEdition>
             */
            class($read) extends PlanReviewEditionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PlanReviewEdition>): LengthAwarePaginator<int, PlanReviewEdition>  $read
     * @return PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>>&PaginatorResolver<PlanReviewEdition>
     */
    protected static function makePaginator(Closure $read): PlanReviewEditionResolver&PaginatorResolver
    {
        return new
            /**
             * @extends PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>>
             *
             * @implements PaginatorResolver<PlanReviewEdition>
             */
            class($read) extends PlanReviewEditionResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(PlanReviewEdition::query());

        return ($this->read)($query);
    }
}
