<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\ModuleRuleBundleResolver;
use App\Shell\Models\ModuleRuleBundle;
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
 * The standard makers of ModuleRuleBundleResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ModuleRuleBundle>
 *
 * @phpstan-type ModuleRuleBundleRecordResult ModuleRuleBundleResolver<ModuleRuleBundle>&RecordResolver<ModuleRuleBundle>
 * @phpstan-type ModuleRuleBundleOptionResult ModuleRuleBundleResolver<Option<ModuleRuleBundle>>&OptionResolver<ModuleRuleBundle>
 * @phpstan-type ModuleRuleBundleCollectionResult ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>&CollectionResolver<ModuleRuleBundle>
 * @phpstan-type ModuleRuleBundlePaginatorResult ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>&PaginatorResolver<ModuleRuleBundle>
 */
trait ModuleRuleBundleResolverMakers
{
    /**
     * @use ResolvesRecords<ModuleRuleBundle, ModuleRuleBundleRecordResult, ModuleRuleBundleOptionResult, ModuleRuleBundleCollectionResult, ModuleRuleBundlePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>
     */
    protected static function scopeOneById(string $id): ModuleRuleBundleResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>
     */
    protected static function scopeOptionalById(string $id): ModuleRuleBundleResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>
     */
    protected static function scopeManyById(string ...$ids): ModuleRuleBundleResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ModuleRuleBundleResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>
     */
    public static function oneInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>
     */
    public static function optionalInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>
     */
    public static function manyInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ModuleRuleBundleResolver&PaginatorResolver {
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
     * The read is given the ModuleRuleBundle records the caller may read.
     *
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ModuleRuleBundle>
     */
    public static function modelClass(): string
    {
        return ModuleRuleBundle::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ModuleRuleBundle::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ModuleRuleBundle::class);
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): ModuleRuleBundle  $read
     * @return ModuleRuleBundleResolver<ModuleRuleBundle>&RecordResolver<ModuleRuleBundle>
     */
    protected static function makeRecord(Closure $read): ModuleRuleBundleResolver&RecordResolver
    {
        return new
            /**
             * @extends ModuleRuleBundleResolver<ModuleRuleBundle>
             *
             * @implements RecordResolver<ModuleRuleBundle>
             */
            class($read) extends ModuleRuleBundleResolver implements RecordResolver
            {
                final public function resolve(): ModuleRuleBundle
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): Option<ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>>&OptionResolver<ModuleRuleBundle>
     */
    protected static function makeOption(Closure $read): ModuleRuleBundleResolver&OptionResolver
    {
        return new
            /**
             * @extends ModuleRuleBundleResolver<Option<ModuleRuleBundle>>
             *
             * @implements OptionResolver<ModuleRuleBundle>
             */
            class($read) extends ModuleRuleBundleResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): Collection<int, ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>&CollectionResolver<ModuleRuleBundle>
     */
    protected static function makeCollection(Closure $read): ModuleRuleBundleResolver&CollectionResolver
    {
        return new
            /**
             * @extends ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>
             *
             * @implements CollectionResolver<ModuleRuleBundle>
             */
            class($read) extends ModuleRuleBundleResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): LengthAwarePaginator<int, ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>&PaginatorResolver<ModuleRuleBundle>
     */
    protected static function makePaginator(Closure $read): ModuleRuleBundleResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>
             *
             * @implements PaginatorResolver<ModuleRuleBundle>
             */
            class($read) extends ModuleRuleBundleResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ModuleRuleBundle::query());

        return ($this->read)($query);
    }
}
