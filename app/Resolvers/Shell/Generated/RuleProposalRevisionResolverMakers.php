<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\RuleProposalRevisionResolver;
use App\Shell\Models\RuleProposalRevision;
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
 * The standard makers of RuleProposalRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RuleProposalRevision>
 *
 * @phpstan-type RuleProposalRevisionRecordResult RuleProposalRevisionResolver<RuleProposalRevision>&RecordResolver<RuleProposalRevision>
 * @phpstan-type RuleProposalRevisionOptionResult RuleProposalRevisionResolver<Option<RuleProposalRevision>>&OptionResolver<RuleProposalRevision>
 * @phpstan-type RuleProposalRevisionCollectionResult RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>>&CollectionResolver<RuleProposalRevision>
 * @phpstan-type RuleProposalRevisionPaginatorResult RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>>&PaginatorResolver<RuleProposalRevision>
 */
trait RuleProposalRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<RuleProposalRevision, RuleProposalRevisionRecordResult, RuleProposalRevisionOptionResult, RuleProposalRevisionCollectionResult, RuleProposalRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>
     */
    protected static function scopeOneById(string $id): RuleProposalRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>
     */
    protected static function scopeOptionalById(string $id): RuleProposalRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>
     */
    protected static function scopeManyById(string ...$ids): RuleProposalRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RuleProposalRevisionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposalRevision>): mixed) | RecordScope<RuleProposalRevision>  $scope
     * @return RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): RuleProposalRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposalRevision>): mixed) | RecordScope<RuleProposalRevision>  $scope
     * @return RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): RuleProposalRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposalRevision>): mixed) | RecordScope<RuleProposalRevision>  $scope
     * @return RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): RuleProposalRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposalRevision>): mixed) | RecordScope<RuleProposalRevision>  $scope
     * @return RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RuleProposalRevisionResolver&PaginatorResolver {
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
     * A resolver of RuleProposalRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RuleProposalRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RuleProposalRevision>
     */
    public static function modelClass(): string
    {
        return RuleProposalRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RuleProposalRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RuleProposalRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposalRevision>): RuleProposalRevision  $read
     * @return RuleProposalRevisionResolver<RuleProposalRevision>&RecordResolver<RuleProposalRevision>
     */
    protected static function makeRecord(Closure $read): RuleProposalRevisionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalRevisionResolver<RuleProposalRevision>
             *
             * @implements RecordResolver<RuleProposalRevision>
             */
            class extends RuleProposalRevisionResolver implements RecordResolver
            {
                final public function resolve(): RuleProposalRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposalRevision>): Option<RuleProposalRevision>  $read
     * @return RuleProposalRevisionResolver<Option<RuleProposalRevision>>&OptionResolver<RuleProposalRevision>
     */
    protected static function makeOption(Closure $read): RuleProposalRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalRevisionResolver<Option<RuleProposalRevision>>
             *
             * @implements OptionResolver<RuleProposalRevision>
             */
            class extends RuleProposalRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposalRevision>): Collection<int, RuleProposalRevision>  $read
     * @return RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>>&CollectionResolver<RuleProposalRevision>
     */
    protected static function makeCollection(Closure $read): RuleProposalRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>>
             *
             * @implements CollectionResolver<RuleProposalRevision>
             */
            class extends RuleProposalRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposalRevision>): LengthAwarePaginator<int, RuleProposalRevision>  $read
     * @return RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>>&PaginatorResolver<RuleProposalRevision>
     */
    protected static function makePaginator(Closure $read): RuleProposalRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>>
             *
             * @implements PaginatorResolver<RuleProposalRevision>
             */
            class extends RuleProposalRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(RuleProposalRevision::query());

        return $this->readFrom($query);
    }
}
