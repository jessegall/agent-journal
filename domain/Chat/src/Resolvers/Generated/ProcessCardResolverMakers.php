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
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ProcessCardResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ProcessCardResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProcessCard>
 *
 * @phpstan-type ProcessCardRecordResult ProcessCardResolver<ProcessCard>&RecordResolver<ProcessCard>
 * @phpstan-type ProcessCardOptionResult ProcessCardResolver<Option<ProcessCard>>&OptionResolver<ProcessCard>
 * @phpstan-type ProcessCardCollectionResult ProcessCardResolver<Collection<int, ProcessCard>>&CollectionResolver<ProcessCard>
 * @phpstan-type ProcessCardPaginatorResult ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>>&PaginatorResolver<ProcessCard>
 */
trait ProcessCardResolverMakers
{
    /**
     * @use ResolvesRecords<ProcessCard, ProcessCardRecordResult, ProcessCardOptionResult, ProcessCardCollectionResult, ProcessCardPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProcessCardResolver<ProcessCard> & RecordResolver<ProcessCard>
     */
    protected static function scopeOneById(string $id): ProcessCardResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessCardResolver<Option<ProcessCard>> & OptionResolver<ProcessCard>
     */
    protected static function scopeOptionalById(string $id): ProcessCardResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProcessCardResolver<Collection<int, ProcessCard>> & CollectionResolver<ProcessCard>
     */
    protected static function scopeManyById(string ...$ids): ProcessCardResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>> & PaginatorResolver<ProcessCard>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProcessCardResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessCard>): mixed) | RecordScope<ProcessCard>  $scope
     * @return ProcessCardResolver<ProcessCard> & RecordResolver<ProcessCard>
     */
    public static function oneInScope(callable|RecordScope $scope): ProcessCardResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessCard>): mixed) | RecordScope<ProcessCard>  $scope
     * @return ProcessCardResolver<Option<ProcessCard>> & OptionResolver<ProcessCard>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProcessCardResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessCard>): mixed) | RecordScope<ProcessCard>  $scope
     * @return ProcessCardResolver<Collection<int, ProcessCard>> & CollectionResolver<ProcessCard>
     */
    public static function manyInScope(callable|RecordScope $scope): ProcessCardResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProcessCard>): mixed) | RecordScope<ProcessCard>  $scope
     * @return ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>> & PaginatorResolver<ProcessCard>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProcessCardResolver&PaginatorResolver {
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
     * A resolver of ProcessCard records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProcessCard>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProcessCard>
     */
    public static function modelClass(): string
    {
        return ProcessCard::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProcessCard::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProcessCard::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessCard>): ProcessCard  $read
     * @return ProcessCardResolver<ProcessCard>&RecordResolver<ProcessCard>
     */
    protected static function makeRecord(Closure $read): ProcessCardResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProcessCardResolver<ProcessCard>
             *
             * @implements RecordResolver<ProcessCard>
             */
            class extends ProcessCardResolver implements RecordResolver
            {
                final public function resolve(): ProcessCard
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessCard>): Option<ProcessCard>  $read
     * @return ProcessCardResolver<Option<ProcessCard>>&OptionResolver<ProcessCard>
     */
    protected static function makeOption(Closure $read): ProcessCardResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProcessCardResolver<Option<ProcessCard>>
             *
             * @implements OptionResolver<ProcessCard>
             */
            class extends ProcessCardResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessCard>): Collection<int, ProcessCard>  $read
     * @return ProcessCardResolver<Collection<int, ProcessCard>>&CollectionResolver<ProcessCard>
     */
    protected static function makeCollection(Closure $read): ProcessCardResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProcessCardResolver<Collection<int, ProcessCard>>
             *
             * @implements CollectionResolver<ProcessCard>
             */
            class extends ProcessCardResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProcessCard>): LengthAwarePaginator<int, ProcessCard>  $read
     * @return ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>>&PaginatorResolver<ProcessCard>
     */
    protected static function makePaginator(Closure $read): ProcessCardResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>>
             *
             * @implements PaginatorResolver<ProcessCard>
             */
            class extends ProcessCardResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProcessCard::query());

        return $this->readFrom($query);
    }
}
