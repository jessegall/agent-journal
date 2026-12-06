<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers\Generated;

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
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of RuleResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Rule>
 *
 * @phpstan-type RuleRecordResult RuleResolver<Rule>&RecordResolver<Rule>
 * @phpstan-type RuleOptionResult RuleResolver<Option<Rule>>&OptionResolver<Rule>
 * @phpstan-type RuleCollectionResult RuleResolver<Collection<int, Rule>>&CollectionResolver<Rule>
 * @phpstan-type RulePaginatorResult RuleResolver<LengthAwarePaginator<int, Rule>>&PaginatorResolver<Rule>
 */
trait RuleResolverMakers
{
    /**
     * @use ResolvesRecords<Rule, RuleRecordResult, RuleOptionResult, RuleCollectionResult, RulePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RuleResolver<Rule> & RecordResolver<Rule>
     */
    protected static function scopeOneById(string $id): RuleResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RuleResolver<Option<Rule>> & OptionResolver<Rule>
     */
    protected static function scopeOptionalById(string $id): RuleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>
     */
    protected static function scopeManyById(string ...$ids): RuleResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RuleResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Rule> & RecordResolver<Rule>
     */
    public static function oneInScope(callable|RecordScope $scope): RuleResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Option<Rule>> & OptionResolver<Rule>
     */
    public static function optionalInScope(callable|RecordScope $scope): RuleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>
     */
    public static function manyInScope(callable|RecordScope $scope): RuleResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RuleResolver&PaginatorResolver {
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
     * A resolver of Rule records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Rule>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Rule>
     */
    public static function modelClass(): string
    {
        return Rule::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Rule::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Rule::class);
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): Rule  $read
     * @return RuleResolver<Rule>&RecordResolver<Rule>
     */
    protected static function makeRecord(Closure $read): RuleResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RuleResolver<Rule>
             *
             * @implements RecordResolver<Rule>
             */
            class extends RuleResolver implements RecordResolver
            {
                final public function resolve(): Rule
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): Option<Rule>  $read
     * @return RuleResolver<Option<Rule>>&OptionResolver<Rule>
     */
    protected static function makeOption(Closure $read): RuleResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RuleResolver<Option<Rule>>
             *
             * @implements OptionResolver<Rule>
             */
            class extends RuleResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): Collection<int, Rule>  $read
     * @return RuleResolver<Collection<int, Rule>>&CollectionResolver<Rule>
     */
    protected static function makeCollection(Closure $read): RuleResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RuleResolver<Collection<int, Rule>>
             *
             * @implements CollectionResolver<Rule>
             */
            class extends RuleResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): LengthAwarePaginator<int, Rule>  $read
     * @return RuleResolver<LengthAwarePaginator<int, Rule>>&PaginatorResolver<Rule>
     */
    protected static function makePaginator(Closure $read): RuleResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RuleResolver<LengthAwarePaginator<int, Rule>>
             *
             * @implements PaginatorResolver<Rule>
             */
            class extends RuleResolver implements PaginatorResolver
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
        $query = $this->readQuery(Rule::query());

        return $this->readFrom($query);
    }
}
