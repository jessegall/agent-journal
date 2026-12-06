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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return RuleResolver<Option<Rule>> & OptionResolver<Rule>
     */
    protected static function scopeOptionalById(string $id): RuleResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>
     */
    protected static function scopeManyById(string ...$ids): RuleResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RuleResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Rule> & RecordResolver<Rule>
     */
    public static function oneInScope(callable|RecordScope $scope): RuleResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Option<Rule>> & OptionResolver<Rule>
     */
    public static function optionalInScope(callable|RecordScope $scope): RuleResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<Collection<int, Rule>> & CollectionResolver<Rule>
     */
    public static function manyInScope(callable|RecordScope $scope): RuleResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Rule>): mixed) | RecordScope<Rule>  $scope
     * @return RuleResolver<LengthAwarePaginator<int, Rule>> & PaginatorResolver<Rule>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RuleResolver&PaginatorResolver {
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
     * The read is given the Rule records the caller may read.
     *
     * @param  Closure(JournalBuilder<Rule>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends RuleResolver<Rule>
             *
             * @implements RecordResolver<Rule>
             */
            class($read) extends RuleResolver implements RecordResolver
            {
                final public function resolve(): Rule
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): Option<Rule>  $read
     * @return RuleResolver<Option<Rule>>&OptionResolver<Rule>
     */
    protected static function makeOption(Closure $read): RuleResolver&OptionResolver
    {
        return new
            /**
             * @extends RuleResolver<Option<Rule>>
             *
             * @implements OptionResolver<Rule>
             */
            class($read) extends RuleResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): Collection<int, Rule>  $read
     * @return RuleResolver<Collection<int, Rule>>&CollectionResolver<Rule>
     */
    protected static function makeCollection(Closure $read): RuleResolver&CollectionResolver
    {
        return new
            /**
             * @extends RuleResolver<Collection<int, Rule>>
             *
             * @implements CollectionResolver<Rule>
             */
            class($read) extends RuleResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Rule>): LengthAwarePaginator<int, Rule>  $read
     * @return RuleResolver<LengthAwarePaginator<int, Rule>>&PaginatorResolver<Rule>
     */
    protected static function makePaginator(Closure $read): RuleResolver&PaginatorResolver
    {
        return new
            /**
             * @extends RuleResolver<LengthAwarePaginator<int, Rule>>
             *
             * @implements PaginatorResolver<Rule>
             */
            class($read) extends RuleResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };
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
        $query = $this->queryAsAsked(Rule::query());

        return ($this->read)($query);
    }
}
