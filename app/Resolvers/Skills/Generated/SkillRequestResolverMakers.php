<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\SkillRequestResolver;
use App\Skills\Models\SkillRequest;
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
 * The standard makers of SkillRequestResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SkillRequest>
 *
 * @phpstan-type SkillRequestRecordResult SkillRequestResolver<SkillRequest>&RecordResolver<SkillRequest>
 * @phpstan-type SkillRequestOptionResult SkillRequestResolver<Option<SkillRequest>>&OptionResolver<SkillRequest>
 * @phpstan-type SkillRequestCollectionResult SkillRequestResolver<Collection<int, SkillRequest>>&CollectionResolver<SkillRequest>
 * @phpstan-type SkillRequestPaginatorResult SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>>&PaginatorResolver<SkillRequest>
 */
trait SkillRequestResolverMakers
{
    /**
     * @use ResolvesRecords<SkillRequest, SkillRequestRecordResult, SkillRequestOptionResult, SkillRequestCollectionResult, SkillRequestPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>
     */
    protected static function scopeOneById(string $id): SkillRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>
     */
    protected static function scopeOptionalById(string $id): SkillRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>
     */
    protected static function scopeManyById(string ...$ids): SkillRequestResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SkillRequestResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRequest>): mixed) | RecordScope<SkillRequest>  $scope
     * @return SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillRequestResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRequest>): mixed) | RecordScope<SkillRequest>  $scope
     * @return SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillRequestResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRequest>): mixed) | RecordScope<SkillRequest>  $scope
     * @return SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillRequestResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRequest>): mixed) | RecordScope<SkillRequest>  $scope
     * @return SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillRequestResolver&PaginatorResolver {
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
     * A resolver of SkillRequest records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SkillRequest>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SkillRequest>
     */
    public static function modelClass(): string
    {
        return SkillRequest::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillRequest::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillRequest::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRequest>): SkillRequest  $read
     * @return SkillRequestResolver<SkillRequest>&RecordResolver<SkillRequest>
     */
    protected static function makeRecord(Closure $read): SkillRequestResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SkillRequestResolver<SkillRequest>
             *
             * @implements RecordResolver<SkillRequest>
             */
            class extends SkillRequestResolver implements RecordResolver
            {
                final public function resolve(): SkillRequest
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRequest>): Option<SkillRequest>  $read
     * @return SkillRequestResolver<Option<SkillRequest>>&OptionResolver<SkillRequest>
     */
    protected static function makeOption(Closure $read): SkillRequestResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SkillRequestResolver<Option<SkillRequest>>
             *
             * @implements OptionResolver<SkillRequest>
             */
            class extends SkillRequestResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRequest>): Collection<int, SkillRequest>  $read
     * @return SkillRequestResolver<Collection<int, SkillRequest>>&CollectionResolver<SkillRequest>
     */
    protected static function makeCollection(Closure $read): SkillRequestResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SkillRequestResolver<Collection<int, SkillRequest>>
             *
             * @implements CollectionResolver<SkillRequest>
             */
            class extends SkillRequestResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRequest>): LengthAwarePaginator<int, SkillRequest>  $read
     * @return SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>>&PaginatorResolver<SkillRequest>
     */
    protected static function makePaginator(Closure $read): SkillRequestResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>>
             *
             * @implements PaginatorResolver<SkillRequest>
             */
            class extends SkillRequestResolver implements PaginatorResolver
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
        $query = $this->readQuery(SkillRequest::query());

        return $this->readFrom($query);
    }
}
