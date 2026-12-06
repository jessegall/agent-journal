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
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TextUploadResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TextUpload>
 *
 * @phpstan-type TextUploadRecordResult TextUploadResolver<TextUpload>&RecordResolver<TextUpload>
 * @phpstan-type TextUploadOptionResult TextUploadResolver<Option<TextUpload>>&OptionResolver<TextUpload>
 * @phpstan-type TextUploadCollectionResult TextUploadResolver<Collection<int, TextUpload>>&CollectionResolver<TextUpload>
 * @phpstan-type TextUploadPaginatorResult TextUploadResolver<LengthAwarePaginator<int, TextUpload>>&PaginatorResolver<TextUpload>
 */
trait TextUploadResolverMakers
{
    /**
     * @use ResolvesRecords<TextUpload, TextUploadRecordResult, TextUploadOptionResult, TextUploadCollectionResult, TextUploadPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TextUploadResolver<TextUpload> & RecordResolver<TextUpload>
     */
    protected static function scopeOneById(string $id): TextUploadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>
     */
    protected static function scopeOptionalById(string $id): TextUploadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>
     */
    protected static function scopeManyById(string ...$ids): TextUploadResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TextUploadResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TextUpload>): mixed) | RecordScope<TextUpload>  $scope
     * @return TextUploadResolver<TextUpload> & RecordResolver<TextUpload>
     */
    public static function oneInScope(callable|RecordScope $scope): TextUploadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUpload>): mixed) | RecordScope<TextUpload>  $scope
     * @return TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>
     */
    public static function optionalInScope(callable|RecordScope $scope): TextUploadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUpload>): mixed) | RecordScope<TextUpload>  $scope
     * @return TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>
     */
    public static function manyInScope(callable|RecordScope $scope): TextUploadResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TextUpload>): mixed) | RecordScope<TextUpload>  $scope
     * @return TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TextUploadResolver&PaginatorResolver {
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
     * A resolver of TextUpload records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TextUpload>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TextUpload>
     */
    public static function modelClass(): string
    {
        return TextUpload::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TextUpload::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TextUpload::class);
    }

    /**
     * @param  Closure(JournalBuilder<TextUpload>): TextUpload  $read
     * @return TextUploadResolver<TextUpload>&RecordResolver<TextUpload>
     */
    protected static function makeRecord(Closure $read): TextUploadResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TextUploadResolver<TextUpload>
             *
             * @implements RecordResolver<TextUpload>
             */
            class extends TextUploadResolver implements RecordResolver
            {
                final public function resolve(): TextUpload
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUpload>): Option<TextUpload>  $read
     * @return TextUploadResolver<Option<TextUpload>>&OptionResolver<TextUpload>
     */
    protected static function makeOption(Closure $read): TextUploadResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TextUploadResolver<Option<TextUpload>>
             *
             * @implements OptionResolver<TextUpload>
             */
            class extends TextUploadResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUpload>): Collection<int, TextUpload>  $read
     * @return TextUploadResolver<Collection<int, TextUpload>>&CollectionResolver<TextUpload>
     */
    protected static function makeCollection(Closure $read): TextUploadResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TextUploadResolver<Collection<int, TextUpload>>
             *
             * @implements CollectionResolver<TextUpload>
             */
            class extends TextUploadResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TextUpload>): LengthAwarePaginator<int, TextUpload>  $read
     * @return TextUploadResolver<LengthAwarePaginator<int, TextUpload>>&PaginatorResolver<TextUpload>
     */
    protected static function makePaginator(Closure $read): TextUploadResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TextUploadResolver<LengthAwarePaginator<int, TextUpload>>
             *
             * @implements PaginatorResolver<TextUpload>
             */
            class extends TextUploadResolver implements PaginatorResolver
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
        $query = $this->readQuery(TextUpload::query());

        return $this->readFrom($query);
    }
}
