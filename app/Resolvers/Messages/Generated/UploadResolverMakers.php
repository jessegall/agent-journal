<?php

declare(strict_types=1);

namespace App\Resolvers\Messages\Generated;

use App\Messages\Models\Upload;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\UploadResolver;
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
 * The standard makers of UploadResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Upload>
 *
 * @phpstan-type UploadRecordResult UploadResolver<Upload>&RecordResolver<Upload>
 * @phpstan-type UploadOptionResult UploadResolver<Option<Upload>>&OptionResolver<Upload>
 * @phpstan-type UploadCollectionResult UploadResolver<Collection<int, Upload>>&CollectionResolver<Upload>
 * @phpstan-type UploadPaginatorResult UploadResolver<LengthAwarePaginator<int, Upload>>&PaginatorResolver<Upload>
 */
trait UploadResolverMakers
{
    /**
     * @use ResolvesRecords<Upload, UploadRecordResult, UploadOptionResult, UploadCollectionResult, UploadPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return UploadResolver<Upload> & RecordResolver<Upload>
     */
    protected static function scopeOneById(string $id): UploadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UploadResolver<Option<Upload>> & OptionResolver<Upload>
     */
    protected static function scopeOptionalById(string $id): UploadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UploadResolver<Collection<int, Upload>> & CollectionResolver<Upload>
     */
    protected static function scopeManyById(string ...$ids): UploadResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return UploadResolver<LengthAwarePaginator<int, Upload>> & PaginatorResolver<Upload>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): UploadResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Upload>): mixed) | RecordScope<Upload>  $scope
     * @return UploadResolver<Upload> & RecordResolver<Upload>
     */
    public static function oneInScope(callable|RecordScope $scope): UploadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Upload>): mixed) | RecordScope<Upload>  $scope
     * @return UploadResolver<Option<Upload>> & OptionResolver<Upload>
     */
    public static function optionalInScope(callable|RecordScope $scope): UploadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Upload>): mixed) | RecordScope<Upload>  $scope
     * @return UploadResolver<Collection<int, Upload>> & CollectionResolver<Upload>
     */
    public static function manyInScope(callable|RecordScope $scope): UploadResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Upload>): mixed) | RecordScope<Upload>  $scope
     * @return UploadResolver<LengthAwarePaginator<int, Upload>> & PaginatorResolver<Upload>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): UploadResolver&PaginatorResolver {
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
     * A resolver of Upload records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Upload>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Upload>
     */
    public static function modelClass(): string
    {
        return Upload::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Upload::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Upload::class);
    }

    /**
     * @param  Closure(JournalBuilder<Upload>): Upload  $read
     * @return UploadResolver<Upload>&RecordResolver<Upload>
     */
    protected static function makeRecord(Closure $read): UploadResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends UploadResolver<Upload>
             *
             * @implements RecordResolver<Upload>
             */
            class extends UploadResolver implements RecordResolver
            {
                final public function resolve(): Upload
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Upload>): Option<Upload>  $read
     * @return UploadResolver<Option<Upload>>&OptionResolver<Upload>
     */
    protected static function makeOption(Closure $read): UploadResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends UploadResolver<Option<Upload>>
             *
             * @implements OptionResolver<Upload>
             */
            class extends UploadResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Upload>): Collection<int, Upload>  $read
     * @return UploadResolver<Collection<int, Upload>>&CollectionResolver<Upload>
     */
    protected static function makeCollection(Closure $read): UploadResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends UploadResolver<Collection<int, Upload>>
             *
             * @implements CollectionResolver<Upload>
             */
            class extends UploadResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Upload>): LengthAwarePaginator<int, Upload>  $read
     * @return UploadResolver<LengthAwarePaginator<int, Upload>>&PaginatorResolver<Upload>
     */
    protected static function makePaginator(Closure $read): UploadResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends UploadResolver<LengthAwarePaginator<int, Upload>>
             *
             * @implements PaginatorResolver<Upload>
             */
            class extends UploadResolver implements PaginatorResolver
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
        $query = $this->readQuery(Upload::query());

        return $this->readFrom($query);
    }
}
