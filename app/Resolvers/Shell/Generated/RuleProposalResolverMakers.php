<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Models\RuleProposal;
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
 * The standard makers of RuleProposalResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RuleProposal>
 *
 * @phpstan-type RuleProposalRecordResult RuleProposalResolver<RuleProposal>&RecordResolver<RuleProposal>
 * @phpstan-type RuleProposalOptionResult RuleProposalResolver<Option<RuleProposal>>&OptionResolver<RuleProposal>
 * @phpstan-type RuleProposalCollectionResult RuleProposalResolver<Collection<int, RuleProposal>>&CollectionResolver<RuleProposal>
 * @phpstan-type RuleProposalPaginatorResult RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>>&PaginatorResolver<RuleProposal>
 */
trait RuleProposalResolverMakers
{
    /**
     * @use ResolvesRecords<RuleProposal, RuleProposalRecordResult, RuleProposalOptionResult, RuleProposalCollectionResult, RuleProposalPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>
     */
    protected static function scopeOneById(string $id): RuleProposalResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>
     */
    protected static function scopeOptionalById(string $id): RuleProposalResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>
     */
    protected static function scopeManyById(string ...$ids): RuleProposalResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RuleProposalResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposal>): mixed) | RecordScope<RuleProposal>  $scope
     * @return RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>
     */
    public static function oneInScope(callable|RecordScope $scope): RuleProposalResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposal>): mixed) | RecordScope<RuleProposal>  $scope
     * @return RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>
     */
    public static function optionalInScope(callable|RecordScope $scope): RuleProposalResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposal>): mixed) | RecordScope<RuleProposal>  $scope
     * @return RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>
     */
    public static function manyInScope(callable|RecordScope $scope): RuleProposalResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RuleProposal>): mixed) | RecordScope<RuleProposal>  $scope
     * @return RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RuleProposalResolver&PaginatorResolver {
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
     * A resolver of RuleProposal records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RuleProposal>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RuleProposal>
     */
    public static function modelClass(): string
    {
        return RuleProposal::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RuleProposal::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RuleProposal::class);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposal>): RuleProposal  $read
     * @return RuleProposalResolver<RuleProposal>&RecordResolver<RuleProposal>
     */
    protected static function makeRecord(Closure $read): RuleProposalResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalResolver<RuleProposal>
             *
             * @implements RecordResolver<RuleProposal>
             */
            class extends RuleProposalResolver implements RecordResolver
            {
                final public function resolve(): RuleProposal
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposal>): Option<RuleProposal>  $read
     * @return RuleProposalResolver<Option<RuleProposal>>&OptionResolver<RuleProposal>
     */
    protected static function makeOption(Closure $read): RuleProposalResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalResolver<Option<RuleProposal>>
             *
             * @implements OptionResolver<RuleProposal>
             */
            class extends RuleProposalResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposal>): Collection<int, RuleProposal>  $read
     * @return RuleProposalResolver<Collection<int, RuleProposal>>&CollectionResolver<RuleProposal>
     */
    protected static function makeCollection(Closure $read): RuleProposalResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalResolver<Collection<int, RuleProposal>>
             *
             * @implements CollectionResolver<RuleProposal>
             */
            class extends RuleProposalResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RuleProposal>): LengthAwarePaginator<int, RuleProposal>  $read
     * @return RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>>&PaginatorResolver<RuleProposal>
     */
    protected static function makePaginator(Closure $read): RuleProposalResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>>
             *
             * @implements PaginatorResolver<RuleProposal>
             */
            class extends RuleProposalResolver implements PaginatorResolver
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
        $query = $this->readQuery(RuleProposal::query());

        return $this->readFrom($query);
    }
}
