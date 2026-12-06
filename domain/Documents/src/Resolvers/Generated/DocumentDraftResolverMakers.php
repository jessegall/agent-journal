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
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentDraftResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of DocumentDraftResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<DocumentDraft>
 *
 * @phpstan-type DocumentDraftRecordResult DocumentDraftResolver<DocumentDraft>&RecordResolver<DocumentDraft>
 * @phpstan-type DocumentDraftOptionResult DocumentDraftResolver<Option<DocumentDraft>>&OptionResolver<DocumentDraft>
 * @phpstan-type DocumentDraftCollectionResult DocumentDraftResolver<Collection<int, DocumentDraft>>&CollectionResolver<DocumentDraft>
 * @phpstan-type DocumentDraftPaginatorResult DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>>&PaginatorResolver<DocumentDraft>
 */
trait DocumentDraftResolverMakers
{
    /**
     * @use ResolvesRecords<DocumentDraft, DocumentDraftRecordResult, DocumentDraftOptionResult, DocumentDraftCollectionResult, DocumentDraftPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>
     */
    protected static function scopeOneById(string $id): DocumentDraftResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>
     */
    protected static function scopeOptionalById(string $id): DocumentDraftResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>
     */
    protected static function scopeManyById(string ...$ids): DocumentDraftResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DocumentDraftResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentDraft>): mixed) | RecordScope<DocumentDraft>  $scope
     * @return DocumentDraftResolver<DocumentDraft> & RecordResolver<DocumentDraft>
     */
    public static function oneInScope(callable|RecordScope $scope): DocumentDraftResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentDraft>): mixed) | RecordScope<DocumentDraft>  $scope
     * @return DocumentDraftResolver<Option<DocumentDraft>> & OptionResolver<DocumentDraft>
     */
    public static function optionalInScope(callable|RecordScope $scope): DocumentDraftResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentDraft>): mixed) | RecordScope<DocumentDraft>  $scope
     * @return DocumentDraftResolver<Collection<int, DocumentDraft>> & CollectionResolver<DocumentDraft>
     */
    public static function manyInScope(callable|RecordScope $scope): DocumentDraftResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DocumentDraft>): mixed) | RecordScope<DocumentDraft>  $scope
     * @return DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>> & PaginatorResolver<DocumentDraft>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DocumentDraftResolver&PaginatorResolver {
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
     * A resolver of DocumentDraft records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<DocumentDraft>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<DocumentDraft>
     */
    public static function modelClass(): string
    {
        return DocumentDraft::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(DocumentDraft::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(DocumentDraft::class);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentDraft>): DocumentDraft  $read
     * @return DocumentDraftResolver<DocumentDraft>&RecordResolver<DocumentDraft>
     */
    protected static function makeRecord(Closure $read): DocumentDraftResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DocumentDraftResolver<DocumentDraft>
             *
             * @implements RecordResolver<DocumentDraft>
             */
            class extends DocumentDraftResolver implements RecordResolver
            {
                final public function resolve(): DocumentDraft
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentDraft>): Option<DocumentDraft>  $read
     * @return DocumentDraftResolver<Option<DocumentDraft>>&OptionResolver<DocumentDraft>
     */
    protected static function makeOption(Closure $read): DocumentDraftResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DocumentDraftResolver<Option<DocumentDraft>>
             *
             * @implements OptionResolver<DocumentDraft>
             */
            class extends DocumentDraftResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentDraft>): Collection<int, DocumentDraft>  $read
     * @return DocumentDraftResolver<Collection<int, DocumentDraft>>&CollectionResolver<DocumentDraft>
     */
    protected static function makeCollection(Closure $read): DocumentDraftResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DocumentDraftResolver<Collection<int, DocumentDraft>>
             *
             * @implements CollectionResolver<DocumentDraft>
             */
            class extends DocumentDraftResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DocumentDraft>): LengthAwarePaginator<int, DocumentDraft>  $read
     * @return DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>>&PaginatorResolver<DocumentDraft>
     */
    protected static function makePaginator(Closure $read): DocumentDraftResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DocumentDraftResolver<LengthAwarePaginator<int, DocumentDraft>>
             *
             * @implements PaginatorResolver<DocumentDraft>
             */
            class extends DocumentDraftResolver implements PaginatorResolver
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
        $query = $this->readQuery(DocumentDraft::query());

        return $this->readFrom($query);
    }
}
