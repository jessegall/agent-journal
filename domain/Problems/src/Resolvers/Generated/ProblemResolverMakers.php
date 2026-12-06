<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Generated;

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
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ProblemResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Problem>
 *
 * @phpstan-type ProblemRecordResult ProblemResolver<Problem>&RecordResolver<Problem>
 * @phpstan-type ProblemOptionResult ProblemResolver<Option<Problem>>&OptionResolver<Problem>
 * @phpstan-type ProblemCollectionResult ProblemResolver<Collection<int, Problem>>&CollectionResolver<Problem>
 * @phpstan-type ProblemPaginatorResult ProblemResolver<LengthAwarePaginator<int, Problem>>&PaginatorResolver<Problem>
 */
trait ProblemResolverMakers
{
    /**
     * @use ResolvesRecords<Problem, ProblemRecordResult, ProblemOptionResult, ProblemCollectionResult, ProblemPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProblemResolver<Problem> & RecordResolver<Problem>
     */
    protected static function scopeOneById(string $id): ProblemResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProblemResolver<Option<Problem>> & OptionResolver<Problem>
     */
    protected static function scopeOptionalById(string $id): ProblemResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>
     */
    protected static function scopeManyById(string ...$ids): ProblemResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProblemResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Problem>): mixed) | RecordScope<Problem>  $scope
     * @return ProblemResolver<Problem> & RecordResolver<Problem>
     */
    public static function oneInScope(callable|RecordScope $scope): ProblemResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Problem>): mixed) | RecordScope<Problem>  $scope
     * @return ProblemResolver<Option<Problem>> & OptionResolver<Problem>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProblemResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Problem>): mixed) | RecordScope<Problem>  $scope
     * @return ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>
     */
    public static function manyInScope(callable|RecordScope $scope): ProblemResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Problem>): mixed) | RecordScope<Problem>  $scope
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProblemResolver&PaginatorResolver {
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
     * The read is given the Problem records the caller may read.
     *
     * @param  Closure(JournalBuilder<Problem>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Problem::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Problem::class);
    }

    /**
     * @param  Closure(JournalBuilder<Problem>): Problem  $read
     * @return ProblemResolver<Problem>&RecordResolver<Problem>
     */
    protected static function makeRecord(Closure $read): ProblemResolver&RecordResolver
    {
        return new
            /**
             * @extends ProblemResolver<Problem>
             *
             * @implements RecordResolver<Problem>
             */
            class($read) extends ProblemResolver implements RecordResolver
            {
                final public function resolve(): Problem
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Problem>): Option<Problem>  $read
     * @return ProblemResolver<Option<Problem>>&OptionResolver<Problem>
     */
    protected static function makeOption(Closure $read): ProblemResolver&OptionResolver
    {
        return new
            /**
             * @extends ProblemResolver<Option<Problem>>
             *
             * @implements OptionResolver<Problem>
             */
            class($read) extends ProblemResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Problem>): Collection<int, Problem>  $read
     * @return ProblemResolver<Collection<int, Problem>>&CollectionResolver<Problem>
     */
    protected static function makeCollection(Closure $read): ProblemResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProblemResolver<Collection<int, Problem>>
             *
             * @implements CollectionResolver<Problem>
             */
            class($read) extends ProblemResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Problem>): LengthAwarePaginator<int, Problem>  $read
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>>&PaginatorResolver<Problem>
     */
    protected static function makePaginator(Closure $read): ProblemResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProblemResolver<LengthAwarePaginator<int, Problem>>
             *
             * @implements PaginatorResolver<Problem>
             */
            class($read) extends ProblemResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(Problem::query());

        return ($this->read)($query);
    }
}
