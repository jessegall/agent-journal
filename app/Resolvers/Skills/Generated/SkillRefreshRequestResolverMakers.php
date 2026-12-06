<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\SkillRefreshRequestResolver;
use App\Skills\Models\SkillRefreshRequest;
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
 * The standard makers of SkillRefreshRequestResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SkillRefreshRequest>
 *
 * @phpstan-type SkillRefreshRequestRecordResult SkillRefreshRequestResolver<SkillRefreshRequest>&RecordResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestOptionResult SkillRefreshRequestResolver<Option<SkillRefreshRequest>>&OptionResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestCollectionResult SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>&CollectionResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestPaginatorResult SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>&PaginatorResolver<SkillRefreshRequest>
 */
trait SkillRefreshRequestResolverMakers
{
    /**
     * @use ResolvesRecords<SkillRefreshRequest, SkillRefreshRequestRecordResult, SkillRefreshRequestOptionResult, SkillRefreshRequestCollectionResult, SkillRefreshRequestPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillRefreshRequestResolver<SkillRefreshRequest> & RecordResolver<SkillRefreshRequest>
     */
    protected static function scopeOneById(string $id): SkillRefreshRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>> & OptionResolver<SkillRefreshRequest>
     */
    protected static function scopeOptionalById(string $id): SkillRefreshRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>> & CollectionResolver<SkillRefreshRequest>
     */
    protected static function scopeManyById(string ...$ids): SkillRefreshRequestResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>> & PaginatorResolver<SkillRefreshRequest>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SkillRefreshRequestResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRefreshRequest>): mixed) | RecordScope<SkillRefreshRequest>  $scope
     * @return SkillRefreshRequestResolver<SkillRefreshRequest> & RecordResolver<SkillRefreshRequest>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillRefreshRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRefreshRequest>): mixed) | RecordScope<SkillRefreshRequest>  $scope
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>> & OptionResolver<SkillRefreshRequest>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillRefreshRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRefreshRequest>): mixed) | RecordScope<SkillRefreshRequest>  $scope
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>> & CollectionResolver<SkillRefreshRequest>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillRefreshRequestResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRefreshRequest>): mixed) | RecordScope<SkillRefreshRequest>  $scope
     * @return SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>> & PaginatorResolver<SkillRefreshRequest>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillRefreshRequestResolver&PaginatorResolver {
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
     * A resolver of SkillRefreshRequest records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SkillRefreshRequest>
     */
    public static function modelClass(): string
    {
        return SkillRefreshRequest::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillRefreshRequest::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillRefreshRequest::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): SkillRefreshRequest  $read
     * @return SkillRefreshRequestResolver<SkillRefreshRequest>&RecordResolver<SkillRefreshRequest>
     */
    protected static function makeRecord(Closure $read): SkillRefreshRequestResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SkillRefreshRequestResolver<SkillRefreshRequest>
             *
             * @implements RecordResolver<SkillRefreshRequest>
             */
            class extends SkillRefreshRequestResolver implements RecordResolver
            {
                final public function resolve(): SkillRefreshRequest
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): Option<SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>>&OptionResolver<SkillRefreshRequest>
     */
    protected static function makeOption(Closure $read): SkillRefreshRequestResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SkillRefreshRequestResolver<Option<SkillRefreshRequest>>
             *
             * @implements OptionResolver<SkillRefreshRequest>
             */
            class extends SkillRefreshRequestResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): Collection<int, SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>&CollectionResolver<SkillRefreshRequest>
     */
    protected static function makeCollection(Closure $read): SkillRefreshRequestResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>
             *
             * @implements CollectionResolver<SkillRefreshRequest>
             */
            class extends SkillRefreshRequestResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): LengthAwarePaginator<int, SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>&PaginatorResolver<SkillRefreshRequest>
     */
    protected static function makePaginator(Closure $read): SkillRefreshRequestResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>
             *
             * @implements PaginatorResolver<SkillRefreshRequest>
             */
            class extends SkillRefreshRequestResolver implements PaginatorResolver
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
        $query = $this->readQuery(SkillRefreshRequest::query());

        return $this->readFrom($query);
    }
}
