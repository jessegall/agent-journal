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
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Resolvers\TextUploadChunkResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TextUploadChunkResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TextUploadChunk>
 *
 * @phpstan-type TextUploadChunkRecordResult TextUploadChunkResolver<TextUploadChunk>&RecordResolver<TextUploadChunk>
 * @phpstan-type TextUploadChunkOptionResult TextUploadChunkResolver<Option<TextUploadChunk>>&OptionResolver<TextUploadChunk>
 * @phpstan-type TextUploadChunkCollectionResult TextUploadChunkResolver<Collection<int, TextUploadChunk>>&CollectionResolver<TextUploadChunk>
 * @phpstan-type TextUploadChunkPaginatorResult TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>>&PaginatorResolver<TextUploadChunk>
 */
trait TextUploadChunkResolverMakers
{
    /**
     * @use ResolvesRecords<TextUploadChunk, TextUploadChunkRecordResult, TextUploadChunkOptionResult, TextUploadChunkCollectionResult, TextUploadChunkPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TextUploadChunkResolver<TextUploadChunk> & RecordResolver<TextUploadChunk>
     */
    protected static function scopeOneById(string $id): TextUploadChunkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TextUploadChunkResolver<Option<TextUploadChunk>> & OptionResolver<TextUploadChunk>
     */
    protected static function scopeOptionalById(string $id): TextUploadChunkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TextUploadChunkResolver<Collection<int, TextUploadChunk>> & CollectionResolver<TextUploadChunk>
     */
    protected static function scopeManyById(string ...$ids): TextUploadChunkResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>> & PaginatorResolver<TextUploadChunk>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TextUploadChunkResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TextUploadChunk>): mixed) | RecordScope<TextUploadChunk>  $scope
     * @return TextUploadChunkResolver<TextUploadChunk> & RecordResolver<TextUploadChunk>
     */
    public static function oneInScope(callable|RecordScope $scope): TextUploadChunkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUploadChunk>): mixed) | RecordScope<TextUploadChunk>  $scope
     * @return TextUploadChunkResolver<Option<TextUploadChunk>> & OptionResolver<TextUploadChunk>
     */
    public static function optionalInScope(callable|RecordScope $scope): TextUploadChunkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUploadChunk>): mixed) | RecordScope<TextUploadChunk>  $scope
     * @return TextUploadChunkResolver<Collection<int, TextUploadChunk>> & CollectionResolver<TextUploadChunk>
     */
    public static function manyInScope(callable|RecordScope $scope): TextUploadChunkResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUploadChunk>): mixed) | RecordScope<TextUploadChunk>  $scope
     * @return TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>> & PaginatorResolver<TextUploadChunk>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TextUploadChunkResolver&PaginatorResolver {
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
     * A resolver of TextUploadChunk records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TextUploadChunk>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TextUploadChunk>
     */
    public static function modelClass(): string
    {
        return TextUploadChunk::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TextUploadChunk::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TextUploadChunk::class);
    }

    /**
     * @param  Closure(JournalBuilder<TextUploadChunk>): TextUploadChunk  $read
     * @return TextUploadChunkResolver<TextUploadChunk>&RecordResolver<TextUploadChunk>
     */
    protected static function makeRecord(Closure $read): TextUploadChunkResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TextUploadChunkResolver<TextUploadChunk>
             *
             * @implements RecordResolver<TextUploadChunk>
             */
            class extends TextUploadChunkResolver implements RecordResolver
            {
                final public function resolve(): TextUploadChunk
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUploadChunk>): Option<TextUploadChunk>  $read
     * @return TextUploadChunkResolver<Option<TextUploadChunk>>&OptionResolver<TextUploadChunk>
     */
    protected static function makeOption(Closure $read): TextUploadChunkResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TextUploadChunkResolver<Option<TextUploadChunk>>
             *
             * @implements OptionResolver<TextUploadChunk>
             */
            class extends TextUploadChunkResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUploadChunk>): Collection<int, TextUploadChunk>  $read
     * @return TextUploadChunkResolver<Collection<int, TextUploadChunk>>&CollectionResolver<TextUploadChunk>
     */
    protected static function makeCollection(Closure $read): TextUploadChunkResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TextUploadChunkResolver<Collection<int, TextUploadChunk>>
             *
             * @implements CollectionResolver<TextUploadChunk>
             */
            class extends TextUploadChunkResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUploadChunk>): LengthAwarePaginator<int, TextUploadChunk>  $read
     * @return TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>>&PaginatorResolver<TextUploadChunk>
     */
    protected static function makePaginator(Closure $read): TextUploadChunkResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>>
             *
             * @implements PaginatorResolver<TextUploadChunk>
             */
            class extends TextUploadChunkResolver implements PaginatorResolver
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
        $query = $this->readQuery(TextUploadChunk::query());

        return $this->readFrom($query);
    }
}
