<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Generated;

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
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Resolvers\DocumentCloseResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of DocumentCloseResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<DocumentClose>
 *
 * @phpstan-type DocumentCloseRecordResult DocumentCloseResolver<DocumentClose>&RecordResolver<DocumentClose>
 * @phpstan-type DocumentCloseOptionResult DocumentCloseResolver<Option<DocumentClose>>&OptionResolver<DocumentClose>
 * @phpstan-type DocumentCloseCollectionResult DocumentCloseResolver<Collection<int, DocumentClose>>&CollectionResolver<DocumentClose>
 * @phpstan-type DocumentClosePaginatorResult DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>>&PaginatorResolver<DocumentClose>
 */
trait DocumentCloseResolverMakers
{
    /**
     * @use ResolvesRecords<DocumentClose, DocumentCloseRecordResult, DocumentCloseOptionResult, DocumentCloseCollectionResult, DocumentClosePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>
     */
    protected static function scopeOneById(string $id): DocumentCloseResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>
     */
    protected static function scopeOptionalById(string $id): DocumentCloseResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>
     */
    protected static function scopeManyById(string ...$ids): DocumentCloseResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DocumentCloseResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentClose>): mixed) | RecordScope<DocumentClose>  $scope
     * @return DocumentCloseResolver<DocumentClose> & RecordResolver<DocumentClose>
     */
    public static function oneInScope(callable|RecordScope $scope): DocumentCloseResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentClose>): mixed) | RecordScope<DocumentClose>  $scope
     * @return DocumentCloseResolver<Option<DocumentClose>> & OptionResolver<DocumentClose>
     */
    public static function optionalInScope(callable|RecordScope $scope): DocumentCloseResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentClose>): mixed) | RecordScope<DocumentClose>  $scope
     * @return DocumentCloseResolver<Collection<int, DocumentClose>> & CollectionResolver<DocumentClose>
     */
    public static function manyInScope(callable|RecordScope $scope): DocumentCloseResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentClose>): mixed) | RecordScope<DocumentClose>  $scope
     * @return DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>> & PaginatorResolver<DocumentClose>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DocumentCloseResolver&PaginatorResolver {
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
     * A resolver of DocumentClose records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<DocumentClose>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<DocumentClose>
     */
    public static function modelClass(): string
    {
        return DocumentClose::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(DocumentClose::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(DocumentClose::class);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentClose>): DocumentClose  $read
     * @return DocumentCloseResolver<DocumentClose>&RecordResolver<DocumentClose>
     */
    protected static function makeRecord(Closure $read): DocumentCloseResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DocumentCloseResolver<DocumentClose>
             *
             * @implements RecordResolver<DocumentClose>
             */
            class extends DocumentCloseResolver implements RecordResolver
            {
                final public function resolve(): DocumentClose
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentClose>): Option<DocumentClose>  $read
     * @return DocumentCloseResolver<Option<DocumentClose>>&OptionResolver<DocumentClose>
     */
    protected static function makeOption(Closure $read): DocumentCloseResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DocumentCloseResolver<Option<DocumentClose>>
             *
             * @implements OptionResolver<DocumentClose>
             */
            class extends DocumentCloseResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentClose>): Collection<int, DocumentClose>  $read
     * @return DocumentCloseResolver<Collection<int, DocumentClose>>&CollectionResolver<DocumentClose>
     */
    protected static function makeCollection(Closure $read): DocumentCloseResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DocumentCloseResolver<Collection<int, DocumentClose>>
             *
             * @implements CollectionResolver<DocumentClose>
             */
            class extends DocumentCloseResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentClose>): LengthAwarePaginator<int, DocumentClose>  $read
     * @return DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>>&PaginatorResolver<DocumentClose>
     */
    protected static function makePaginator(Closure $read): DocumentCloseResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DocumentCloseResolver<LengthAwarePaginator<int, DocumentClose>>
             *
             * @implements PaginatorResolver<DocumentClose>
             */
            class extends DocumentCloseResolver implements PaginatorResolver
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
        $query = $this->readQuery(DocumentClose::query());

        return $this->readFrom($query);
    }
}
