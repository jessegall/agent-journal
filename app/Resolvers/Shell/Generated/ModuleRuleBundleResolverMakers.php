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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>
     */
    protected static function scopeOptionalById(string $id): ModuleRuleBundleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>
     */
    protected static function scopeManyById(string ...$ids): ModuleRuleBundleResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ModuleRuleBundleResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>
     */
    public static function oneInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>
     */
    public static function optionalInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>
     */
    public static function manyInScope(callable|RecordScope $scope): ModuleRuleBundleResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ModuleRuleBundle>): mixed) | RecordScope<ModuleRuleBundle>  $scope
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ModuleRuleBundleResolver&PaginatorResolver {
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
     * A resolver of ModuleRuleBundle records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends ModuleRuleBundleResolver<ModuleRuleBundle>
             *
             * @implements RecordResolver<ModuleRuleBundle>
             */
            class extends ModuleRuleBundleResolver implements RecordResolver
            {
                final public function resolve(): ModuleRuleBundle
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): Option<ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>>&OptionResolver<ModuleRuleBundle>
     */
    protected static function makeOption(Closure $read): ModuleRuleBundleResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ModuleRuleBundleResolver<Option<ModuleRuleBundle>>
             *
             * @implements OptionResolver<ModuleRuleBundle>
             */
            class extends ModuleRuleBundleResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): Collection<int, ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>&CollectionResolver<ModuleRuleBundle>
     */
    protected static function makeCollection(Closure $read): ModuleRuleBundleResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>
             *
             * @implements CollectionResolver<ModuleRuleBundle>
             */
            class extends ModuleRuleBundleResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ModuleRuleBundle>): LengthAwarePaginator<int, ModuleRuleBundle>  $read
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>&PaginatorResolver<ModuleRuleBundle>
     */
    protected static function makePaginator(Closure $read): ModuleRuleBundleResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>
             *
             * @implements PaginatorResolver<ModuleRuleBundle>
             */
            class extends ModuleRuleBundleResolver implements PaginatorResolver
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
        $query = $this->readQuery(ModuleRuleBundle::query());

        return $this->readFrom($query);
    }
}
