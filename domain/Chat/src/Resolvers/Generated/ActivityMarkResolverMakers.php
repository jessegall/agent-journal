<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Generated;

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
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Resolvers\ActivityMarkResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ActivityMarkResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ActivityMark>
 *
 * @phpstan-type ActivityMarkRecordResult ActivityMarkResolver<ActivityMark>&RecordResolver<ActivityMark>
 * @phpstan-type ActivityMarkOptionResult ActivityMarkResolver<Option<ActivityMark>>&OptionResolver<ActivityMark>
 * @phpstan-type ActivityMarkCollectionResult ActivityMarkResolver<Collection<int, ActivityMark>>&CollectionResolver<ActivityMark>
 * @phpstan-type ActivityMarkPaginatorResult ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>>&PaginatorResolver<ActivityMark>
 */
trait ActivityMarkResolverMakers
{
    /**
     * @use ResolvesRecords<ActivityMark, ActivityMarkRecordResult, ActivityMarkOptionResult, ActivityMarkCollectionResult, ActivityMarkPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ActivityMarkResolver<ActivityMark> & RecordResolver<ActivityMark>
     */
    protected static function scopeOneById(string $id): ActivityMarkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ActivityMarkResolver<Option<ActivityMark>> & OptionResolver<ActivityMark>
     */
    protected static function scopeOptionalById(string $id): ActivityMarkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ActivityMarkResolver<Collection<int, ActivityMark>> & CollectionResolver<ActivityMark>
     */
    protected static function scopeManyById(string ...$ids): ActivityMarkResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> & PaginatorResolver<ActivityMark>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ActivityMarkResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ActivityMark>): mixed) | RecordScope<ActivityMark>  $scope
     * @return ActivityMarkResolver<ActivityMark> & RecordResolver<ActivityMark>
     */
    public static function oneInScope(callable|RecordScope $scope): ActivityMarkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ActivityMark>): mixed) | RecordScope<ActivityMark>  $scope
     * @return ActivityMarkResolver<Option<ActivityMark>> & OptionResolver<ActivityMark>
     */
    public static function optionalInScope(callable|RecordScope $scope): ActivityMarkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ActivityMark>): mixed) | RecordScope<ActivityMark>  $scope
     * @return ActivityMarkResolver<Collection<int, ActivityMark>> & CollectionResolver<ActivityMark>
     */
    public static function manyInScope(callable|RecordScope $scope): ActivityMarkResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ActivityMark>): mixed) | RecordScope<ActivityMark>  $scope
     * @return ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> & PaginatorResolver<ActivityMark>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ActivityMarkResolver&PaginatorResolver {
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
     * A resolver of ActivityMark records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ActivityMark>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ActivityMark>
     */
    public static function modelClass(): string
    {
        return ActivityMark::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ActivityMark::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ActivityMark::class);
    }

    /**
     * @param  Closure(JournalBuilder<ActivityMark>): ActivityMark  $read
     * @return ActivityMarkResolver<ActivityMark>&RecordResolver<ActivityMark>
     */
    protected static function makeRecord(Closure $read): ActivityMarkResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ActivityMarkResolver<ActivityMark>
             *
             * @implements RecordResolver<ActivityMark>
             */
            class extends ActivityMarkResolver implements RecordResolver
            {
                final public function resolve(): ActivityMark
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ActivityMark>): Option<ActivityMark>  $read
     * @return ActivityMarkResolver<Option<ActivityMark>>&OptionResolver<ActivityMark>
     */
    protected static function makeOption(Closure $read): ActivityMarkResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ActivityMarkResolver<Option<ActivityMark>>
             *
             * @implements OptionResolver<ActivityMark>
             */
            class extends ActivityMarkResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ActivityMark>): Collection<int, ActivityMark>  $read
     * @return ActivityMarkResolver<Collection<int, ActivityMark>>&CollectionResolver<ActivityMark>
     */
    protected static function makeCollection(Closure $read): ActivityMarkResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ActivityMarkResolver<Collection<int, ActivityMark>>
             *
             * @implements CollectionResolver<ActivityMark>
             */
            class extends ActivityMarkResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ActivityMark>): LengthAwarePaginator<int, ActivityMark>  $read
     * @return ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>>&PaginatorResolver<ActivityMark>
     */
    protected static function makePaginator(Closure $read): ActivityMarkResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>>
             *
             * @implements PaginatorResolver<ActivityMark>
             */
            class extends ActivityMarkResolver implements PaginatorResolver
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
        $query = $this->readQuery(ActivityMark::query());

        return $this->readFrom($query);
    }
}
