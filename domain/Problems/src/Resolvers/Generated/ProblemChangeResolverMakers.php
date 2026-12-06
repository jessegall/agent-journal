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
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ProblemChangeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProblemChange>
 *
 * @phpstan-type ProblemChangeRecordResult ProblemChangeResolver<ProblemChange>&RecordResolver<ProblemChange>
 * @phpstan-type ProblemChangeOptionResult ProblemChangeResolver<Option<ProblemChange>>&OptionResolver<ProblemChange>
 * @phpstan-type ProblemChangeCollectionResult ProblemChangeResolver<Collection<int, ProblemChange>>&CollectionResolver<ProblemChange>
 * @phpstan-type ProblemChangePaginatorResult ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>>&PaginatorResolver<ProblemChange>
 */
trait ProblemChangeResolverMakers
{
    /**
     * @use ResolvesRecords<ProblemChange, ProblemChangeRecordResult, ProblemChangeOptionResult, ProblemChangeCollectionResult, ProblemChangePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>
     */
    protected static function scopeOneById(string $id): ProblemChangeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>
     */
    protected static function scopeOptionalById(string $id): ProblemChangeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>
     */
    protected static function scopeManyById(string ...$ids): ProblemChangeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProblemChangeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemChange>): mixed) | RecordScope<ProblemChange>  $scope
     * @return ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>
     */
    public static function oneInScope(callable|RecordScope $scope): ProblemChangeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemChange>): mixed) | RecordScope<ProblemChange>  $scope
     * @return ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProblemChangeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemChange>): mixed) | RecordScope<ProblemChange>  $scope
     * @return ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>
     */
    public static function manyInScope(callable|RecordScope $scope): ProblemChangeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemChange>): mixed) | RecordScope<ProblemChange>  $scope
     * @return ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProblemChangeResolver&PaginatorResolver {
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
     * A resolver of ProblemChange records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProblemChange>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProblemChange>
     */
    public static function modelClass(): string
    {
        return ProblemChange::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProblemChange::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProblemChange::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemChange>): ProblemChange  $read
     * @return ProblemChangeResolver<ProblemChange>&RecordResolver<ProblemChange>
     */
    protected static function makeRecord(Closure $read): ProblemChangeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProblemChangeResolver<ProblemChange>
             *
             * @implements RecordResolver<ProblemChange>
             */
            class extends ProblemChangeResolver implements RecordResolver
            {
                final public function resolve(): ProblemChange
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemChange>): Option<ProblemChange>  $read
     * @return ProblemChangeResolver<Option<ProblemChange>>&OptionResolver<ProblemChange>
     */
    protected static function makeOption(Closure $read): ProblemChangeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProblemChangeResolver<Option<ProblemChange>>
             *
             * @implements OptionResolver<ProblemChange>
             */
            class extends ProblemChangeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemChange>): Collection<int, ProblemChange>  $read
     * @return ProblemChangeResolver<Collection<int, ProblemChange>>&CollectionResolver<ProblemChange>
     */
    protected static function makeCollection(Closure $read): ProblemChangeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProblemChangeResolver<Collection<int, ProblemChange>>
             *
             * @implements CollectionResolver<ProblemChange>
             */
            class extends ProblemChangeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemChange>): LengthAwarePaginator<int, ProblemChange>  $read
     * @return ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>>&PaginatorResolver<ProblemChange>
     */
    protected static function makePaginator(Closure $read): ProblemChangeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>>
             *
             * @implements PaginatorResolver<ProblemChange>
             */
            class extends ProblemChangeResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProblemChange::query());

        return $this->readFrom($query);
    }
}
