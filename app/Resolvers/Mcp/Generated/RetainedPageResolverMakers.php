<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp\Generated;

use App\Mcp\Models\RetainedPage;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Mcp\RetainedPageResolver;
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
 * The standard makers of RetainedPageResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RetainedPage>
 *
 * @phpstan-type RetainedPageRecordResult RetainedPageResolver<RetainedPage>&RecordResolver<RetainedPage>
 * @phpstan-type RetainedPageOptionResult RetainedPageResolver<Option<RetainedPage>>&OptionResolver<RetainedPage>
 * @phpstan-type RetainedPageCollectionResult RetainedPageResolver<Collection<int, RetainedPage>>&CollectionResolver<RetainedPage>
 * @phpstan-type RetainedPagePaginatorResult RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>>&PaginatorResolver<RetainedPage>
 */
trait RetainedPageResolverMakers
{
    /**
     * @use ResolvesRecords<RetainedPage, RetainedPageRecordResult, RetainedPageOptionResult, RetainedPageCollectionResult, RetainedPagePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>
     */
    protected static function scopeOneById(string $id): RetainedPageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>
     */
    protected static function scopeOptionalById(string $id): RetainedPageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>
     */
    protected static function scopeManyById(string ...$ids): RetainedPageResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RetainedPageResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<RetainedPage>): mixed) | RecordScope<RetainedPage>  $scope
     * @return RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>
     */
    public static function oneInScope(callable|RecordScope $scope): RetainedPageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RetainedPage>): mixed) | RecordScope<RetainedPage>  $scope
     * @return RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>
     */
    public static function optionalInScope(callable|RecordScope $scope): RetainedPageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RetainedPage>): mixed) | RecordScope<RetainedPage>  $scope
     * @return RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>
     */
    public static function manyInScope(callable|RecordScope $scope): RetainedPageResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RetainedPage>): mixed) | RecordScope<RetainedPage>  $scope
     * @return RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RetainedPageResolver&PaginatorResolver {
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
     * A resolver of RetainedPage records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RetainedPage>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RetainedPage>
     */
    public static function modelClass(): string
    {
        return RetainedPage::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RetainedPage::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RetainedPage::class);
    }

    /**
     * @param  Closure(JournalBuilder<RetainedPage>): RetainedPage  $read
     * @return RetainedPageResolver<RetainedPage>&RecordResolver<RetainedPage>
     */
    protected static function makeRecord(Closure $read): RetainedPageResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RetainedPageResolver<RetainedPage>
             *
             * @implements RecordResolver<RetainedPage>
             */
            class extends RetainedPageResolver implements RecordResolver
            {
                final public function resolve(): RetainedPage
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RetainedPage>): Option<RetainedPage>  $read
     * @return RetainedPageResolver<Option<RetainedPage>>&OptionResolver<RetainedPage>
     */
    protected static function makeOption(Closure $read): RetainedPageResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RetainedPageResolver<Option<RetainedPage>>
             *
             * @implements OptionResolver<RetainedPage>
             */
            class extends RetainedPageResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RetainedPage>): Collection<int, RetainedPage>  $read
     * @return RetainedPageResolver<Collection<int, RetainedPage>>&CollectionResolver<RetainedPage>
     */
    protected static function makeCollection(Closure $read): RetainedPageResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RetainedPageResolver<Collection<int, RetainedPage>>
             *
             * @implements CollectionResolver<RetainedPage>
             */
            class extends RetainedPageResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RetainedPage>): LengthAwarePaginator<int, RetainedPage>  $read
     * @return RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>>&PaginatorResolver<RetainedPage>
     */
    protected static function makePaginator(Closure $read): RetainedPageResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>>
             *
             * @implements PaginatorResolver<RetainedPage>
             */
            class extends RetainedPageResolver implements PaginatorResolver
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
        $query = $this->readQuery(RetainedPage::query());

        return $this->readFrom($query);
    }
}
