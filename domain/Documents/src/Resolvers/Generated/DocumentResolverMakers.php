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
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of DocumentResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Document>
 *
 * @phpstan-type DocumentRecordResult DocumentResolver<Document>&RecordResolver<Document>
 * @phpstan-type DocumentOptionResult DocumentResolver<Option<Document>>&OptionResolver<Document>
 * @phpstan-type DocumentCollectionResult DocumentResolver<Collection<int, Document>>&CollectionResolver<Document>
 * @phpstan-type DocumentPaginatorResult DocumentResolver<LengthAwarePaginator<int, Document>>&PaginatorResolver<Document>
 */
trait DocumentResolverMakers
{
    /**
     * @use ResolvesRecords<Document, DocumentRecordResult, DocumentOptionResult, DocumentCollectionResult, DocumentPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DocumentResolver<Document> & RecordResolver<Document>
     */
    protected static function scopeOneById(string $id): DocumentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DocumentResolver<Option<Document>> & OptionResolver<Document>
     */
    protected static function scopeOptionalById(string $id): DocumentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>
     */
    protected static function scopeManyById(string ...$ids): DocumentResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DocumentResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Document>): mixed) | RecordScope<Document>  $scope
     * @return DocumentResolver<Document> & RecordResolver<Document>
     */
    public static function oneInScope(callable|RecordScope $scope): DocumentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Document>): mixed) | RecordScope<Document>  $scope
     * @return DocumentResolver<Option<Document>> & OptionResolver<Document>
     */
    public static function optionalInScope(callable|RecordScope $scope): DocumentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Document>): mixed) | RecordScope<Document>  $scope
     * @return DocumentResolver<Collection<int, Document>> & CollectionResolver<Document>
     */
    public static function manyInScope(callable|RecordScope $scope): DocumentResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Document>): mixed) | RecordScope<Document>  $scope
     * @return DocumentResolver<LengthAwarePaginator<int, Document>> & PaginatorResolver<Document>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DocumentResolver&PaginatorResolver {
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
     * A resolver of Document records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Document>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Document::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Document::class);
    }

    /**
     * @param  Closure(JournalBuilder<Document>): Document  $read
     * @return DocumentResolver<Document>&RecordResolver<Document>
     */
    protected static function makeRecord(Closure $read): DocumentResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DocumentResolver<Document>
             *
             * @implements RecordResolver<Document>
             */
            class extends DocumentResolver implements RecordResolver
            {
                final public function resolve(): Document
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Document>): Option<Document>  $read
     * @return DocumentResolver<Option<Document>>&OptionResolver<Document>
     */
    protected static function makeOption(Closure $read): DocumentResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DocumentResolver<Option<Document>>
             *
             * @implements OptionResolver<Document>
             */
            class extends DocumentResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Document>): Collection<int, Document>  $read
     * @return DocumentResolver<Collection<int, Document>>&CollectionResolver<Document>
     */
    protected static function makeCollection(Closure $read): DocumentResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DocumentResolver<Collection<int, Document>>
             *
             * @implements CollectionResolver<Document>
             */
            class extends DocumentResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Document>): LengthAwarePaginator<int, Document>  $read
     * @return DocumentResolver<LengthAwarePaginator<int, Document>>&PaginatorResolver<Document>
     */
    protected static function makePaginator(Closure $read): DocumentResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DocumentResolver<LengthAwarePaginator<int, Document>>
             *
             * @implements PaginatorResolver<Document>
             */
            class extends DocumentResolver implements PaginatorResolver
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
        $query = $this->readQuery(Document::query());

        return $this->readFrom($query);
    }
}
