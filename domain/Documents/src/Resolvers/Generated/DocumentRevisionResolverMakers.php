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
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\DocumentRevisionResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of DocumentRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<DocumentRevision>
 *
 * @phpstan-type DocumentRevisionRecordResult DocumentRevisionResolver<DocumentRevision>&RecordResolver<DocumentRevision>
 * @phpstan-type DocumentRevisionOptionResult DocumentRevisionResolver<Option<DocumentRevision>>&OptionResolver<DocumentRevision>
 * @phpstan-type DocumentRevisionCollectionResult DocumentRevisionResolver<Collection<int, DocumentRevision>>&CollectionResolver<DocumentRevision>
 * @phpstan-type DocumentRevisionPaginatorResult DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>>&PaginatorResolver<DocumentRevision>
 */
trait DocumentRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<DocumentRevision, DocumentRevisionRecordResult, DocumentRevisionOptionResult, DocumentRevisionCollectionResult, DocumentRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DocumentRevisionResolver<DocumentRevision> & RecordResolver<DocumentRevision>
     */
    protected static function scopeOneById(string $id): DocumentRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return DocumentRevisionResolver<Option<DocumentRevision>> & OptionResolver<DocumentRevision>
     */
    protected static function scopeOptionalById(string $id): DocumentRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return DocumentRevisionResolver<Collection<int, DocumentRevision>> & CollectionResolver<DocumentRevision>
     */
    protected static function scopeManyById(string ...$ids): DocumentRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>> & PaginatorResolver<DocumentRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DocumentRevisionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentRevision>): mixed) | RecordScope<DocumentRevision>  $scope
     * @return DocumentRevisionResolver<DocumentRevision> & RecordResolver<DocumentRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): DocumentRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentRevision>): mixed) | RecordScope<DocumentRevision>  $scope
     * @return DocumentRevisionResolver<Option<DocumentRevision>> & OptionResolver<DocumentRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): DocumentRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentRevision>): mixed) | RecordScope<DocumentRevision>  $scope
     * @return DocumentRevisionResolver<Collection<int, DocumentRevision>> & CollectionResolver<DocumentRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): DocumentRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentRevision>): mixed) | RecordScope<DocumentRevision>  $scope
     * @return DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>> & PaginatorResolver<DocumentRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DocumentRevisionResolver&PaginatorResolver {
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
     * A resolver of DocumentRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<DocumentRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<DocumentRevision>
     */
    public static function modelClass(): string
    {
        return DocumentRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(DocumentRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(DocumentRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentRevision>): DocumentRevision  $read
     * @return DocumentRevisionResolver<DocumentRevision>&RecordResolver<DocumentRevision>
     */
    protected static function makeRecord(Closure $read): DocumentRevisionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DocumentRevisionResolver<DocumentRevision>
             *
             * @implements RecordResolver<DocumentRevision>
             */
            class extends DocumentRevisionResolver implements RecordResolver
            {
                final public function resolve(): DocumentRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentRevision>): Option<DocumentRevision>  $read
     * @return DocumentRevisionResolver<Option<DocumentRevision>>&OptionResolver<DocumentRevision>
     */
    protected static function makeOption(Closure $read): DocumentRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DocumentRevisionResolver<Option<DocumentRevision>>
             *
             * @implements OptionResolver<DocumentRevision>
             */
            class extends DocumentRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentRevision>): Collection<int, DocumentRevision>  $read
     * @return DocumentRevisionResolver<Collection<int, DocumentRevision>>&CollectionResolver<DocumentRevision>
     */
    protected static function makeCollection(Closure $read): DocumentRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DocumentRevisionResolver<Collection<int, DocumentRevision>>
             *
             * @implements CollectionResolver<DocumentRevision>
             */
            class extends DocumentRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentRevision>): LengthAwarePaginator<int, DocumentRevision>  $read
     * @return DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>>&PaginatorResolver<DocumentRevision>
     */
    protected static function makePaginator(Closure $read): DocumentRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>>
             *
             * @implements PaginatorResolver<DocumentRevision>
             */
            class extends DocumentRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(DocumentRevision::query());

        return $this->readFrom($query);
    }
}
