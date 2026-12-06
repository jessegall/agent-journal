<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\RuleRevisionResolver;
use App\Shell\Models\RuleRevision;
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
 * The standard makers of RuleRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RuleRevision>
 *
 * @phpstan-type RuleRevisionRecordResult RuleRevisionResolver<RuleRevision>&RecordResolver<RuleRevision>
 * @phpstan-type RuleRevisionOptionResult RuleRevisionResolver<Option<RuleRevision>>&OptionResolver<RuleRevision>
 * @phpstan-type RuleRevisionCollectionResult RuleRevisionResolver<Collection<int, RuleRevision>>&CollectionResolver<RuleRevision>
 * @phpstan-type RuleRevisionPaginatorResult RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>>&PaginatorResolver<RuleRevision>
 */
trait RuleRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<RuleRevision, RuleRevisionRecordResult, RuleRevisionOptionResult, RuleRevisionCollectionResult, RuleRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>
     */
    protected static function scopeOneById(string $id): RuleRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>
     */
    protected static function scopeOptionalById(string $id): RuleRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>
     */
    protected static function scopeManyById(string ...$ids): RuleRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RuleRevisionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<RuleRevision>): mixed) | RecordScope<RuleRevision>  $scope
     * @return RuleRevisionResolver<RuleRevision> & RecordResolver<RuleRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): RuleRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleRevision>): mixed) | RecordScope<RuleRevision>  $scope
     * @return RuleRevisionResolver<Option<RuleRevision>> & OptionResolver<RuleRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): RuleRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleRevision>): mixed) | RecordScope<RuleRevision>  $scope
     * @return RuleRevisionResolver<Collection<int, RuleRevision>> & CollectionResolver<RuleRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): RuleRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleRevision>): mixed) | RecordScope<RuleRevision>  $scope
     * @return RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>> & PaginatorResolver<RuleRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RuleRevisionResolver&PaginatorResolver {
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
     * A resolver of RuleRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RuleRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RuleRevision>
     */
    public static function modelClass(): string
    {
        return RuleRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RuleRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RuleRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<RuleRevision>): RuleRevision  $read
     * @return RuleRevisionResolver<RuleRevision>&RecordResolver<RuleRevision>
     */
    protected static function makeRecord(Closure $read): RuleRevisionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RuleRevisionResolver<RuleRevision>
             *
             * @implements RecordResolver<RuleRevision>
             */
            class extends RuleRevisionResolver implements RecordResolver
            {
                final public function resolve(): RuleRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleRevision>): Option<RuleRevision>  $read
     * @return RuleRevisionResolver<Option<RuleRevision>>&OptionResolver<RuleRevision>
     */
    protected static function makeOption(Closure $read): RuleRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RuleRevisionResolver<Option<RuleRevision>>
             *
             * @implements OptionResolver<RuleRevision>
             */
            class extends RuleRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleRevision>): Collection<int, RuleRevision>  $read
     * @return RuleRevisionResolver<Collection<int, RuleRevision>>&CollectionResolver<RuleRevision>
     */
    protected static function makeCollection(Closure $read): RuleRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RuleRevisionResolver<Collection<int, RuleRevision>>
             *
             * @implements CollectionResolver<RuleRevision>
             */
            class extends RuleRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleRevision>): LengthAwarePaginator<int, RuleRevision>  $read
     * @return RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>>&PaginatorResolver<RuleRevision>
     */
    protected static function makePaginator(Closure $read): RuleRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RuleRevisionResolver<LengthAwarePaginator<int, RuleRevision>>
             *
             * @implements PaginatorResolver<RuleRevision>
             */
            class extends RuleRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(RuleRevision::query());

        return $this->readFrom($query);
    }
}
