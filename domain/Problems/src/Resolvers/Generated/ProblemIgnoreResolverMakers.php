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
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\ProblemIgnoreResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ProblemIgnoreResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProblemIgnore>
 *
 * @phpstan-type ProblemIgnoreRecordResult ProblemIgnoreResolver<ProblemIgnore>&RecordResolver<ProblemIgnore>
 * @phpstan-type ProblemIgnoreOptionResult ProblemIgnoreResolver<Option<ProblemIgnore>>&OptionResolver<ProblemIgnore>
 * @phpstan-type ProblemIgnoreCollectionResult ProblemIgnoreResolver<Collection<int, ProblemIgnore>>&CollectionResolver<ProblemIgnore>
 * @phpstan-type ProblemIgnorePaginatorResult ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>>&PaginatorResolver<ProblemIgnore>
 */
trait ProblemIgnoreResolverMakers
{
    /**
     * @use ResolvesRecords<ProblemIgnore, ProblemIgnoreRecordResult, ProblemIgnoreOptionResult, ProblemIgnoreCollectionResult, ProblemIgnorePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>
     */
    protected static function scopeOneById(string $id): ProblemIgnoreResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>
     */
    protected static function scopeOptionalById(string $id): ProblemIgnoreResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>
     */
    protected static function scopeManyById(string ...$ids): ProblemIgnoreResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProblemIgnoreResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemIgnore>): mixed) | RecordScope<ProblemIgnore>  $scope
     * @return ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>
     */
    public static function oneInScope(callable|RecordScope $scope): ProblemIgnoreResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemIgnore>): mixed) | RecordScope<ProblemIgnore>  $scope
     * @return ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProblemIgnoreResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemIgnore>): mixed) | RecordScope<ProblemIgnore>  $scope
     * @return ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>
     */
    public static function manyInScope(callable|RecordScope $scope): ProblemIgnoreResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProblemIgnore>): mixed) | RecordScope<ProblemIgnore>  $scope
     * @return ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProblemIgnoreResolver&PaginatorResolver {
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
     * A resolver of ProblemIgnore records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProblemIgnore>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProblemIgnore>
     */
    public static function modelClass(): string
    {
        return ProblemIgnore::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProblemIgnore::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProblemIgnore::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemIgnore>): ProblemIgnore  $read
     * @return ProblemIgnoreResolver<ProblemIgnore>&RecordResolver<ProblemIgnore>
     */
    protected static function makeRecord(Closure $read): ProblemIgnoreResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProblemIgnoreResolver<ProblemIgnore>
             *
             * @implements RecordResolver<ProblemIgnore>
             */
            class extends ProblemIgnoreResolver implements RecordResolver
            {
                final public function resolve(): ProblemIgnore
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemIgnore>): Option<ProblemIgnore>  $read
     * @return ProblemIgnoreResolver<Option<ProblemIgnore>>&OptionResolver<ProblemIgnore>
     */
    protected static function makeOption(Closure $read): ProblemIgnoreResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProblemIgnoreResolver<Option<ProblemIgnore>>
             *
             * @implements OptionResolver<ProblemIgnore>
             */
            class extends ProblemIgnoreResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemIgnore>): Collection<int, ProblemIgnore>  $read
     * @return ProblemIgnoreResolver<Collection<int, ProblemIgnore>>&CollectionResolver<ProblemIgnore>
     */
    protected static function makeCollection(Closure $read): ProblemIgnoreResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProblemIgnoreResolver<Collection<int, ProblemIgnore>>
             *
             * @implements CollectionResolver<ProblemIgnore>
             */
            class extends ProblemIgnoreResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProblemIgnore>): LengthAwarePaginator<int, ProblemIgnore>  $read
     * @return ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>>&PaginatorResolver<ProblemIgnore>
     */
    protected static function makePaginator(Closure $read): ProblemIgnoreResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>>
             *
             * @implements PaginatorResolver<ProblemIgnore>
             */
            class extends ProblemIgnoreResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProblemIgnore::query());

        return $this->readFrom($query);
    }
}
