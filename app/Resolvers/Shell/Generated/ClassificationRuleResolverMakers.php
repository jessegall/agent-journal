<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Models\ClassificationRule;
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
 * The standard makers of ClassificationRuleResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ClassificationRule>
 *
 * @phpstan-type ClassificationRuleRecordResult ClassificationRuleResolver<ClassificationRule>&RecordResolver<ClassificationRule>
 * @phpstan-type ClassificationRuleOptionResult ClassificationRuleResolver<Option<ClassificationRule>>&OptionResolver<ClassificationRule>
 * @phpstan-type ClassificationRuleCollectionResult ClassificationRuleResolver<Collection<int, ClassificationRule>>&CollectionResolver<ClassificationRule>
 * @phpstan-type ClassificationRulePaginatorResult ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>>&PaginatorResolver<ClassificationRule>
 */
trait ClassificationRuleResolverMakers
{
    /**
     * @use ResolvesRecords<ClassificationRule, ClassificationRuleRecordResult, ClassificationRuleOptionResult, ClassificationRuleCollectionResult, ClassificationRulePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ClassificationRuleResolver<ClassificationRule> & RecordResolver<ClassificationRule>
     */
    protected static function scopeOneById(string $id): ClassificationRuleResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ClassificationRuleResolver<Option<ClassificationRule>> & OptionResolver<ClassificationRule>
     */
    protected static function scopeOptionalById(string $id): ClassificationRuleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>> & CollectionResolver<ClassificationRule>
     */
    protected static function scopeManyById(string ...$ids): ClassificationRuleResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>> & PaginatorResolver<ClassificationRule>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ClassificationRuleResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ClassificationRule>): mixed) | RecordScope<ClassificationRule>  $scope
     * @return ClassificationRuleResolver<ClassificationRule> & RecordResolver<ClassificationRule>
     */
    public static function oneInScope(callable|RecordScope $scope): ClassificationRuleResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ClassificationRule>): mixed) | RecordScope<ClassificationRule>  $scope
     * @return ClassificationRuleResolver<Option<ClassificationRule>> & OptionResolver<ClassificationRule>
     */
    public static function optionalInScope(callable|RecordScope $scope): ClassificationRuleResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ClassificationRule>): mixed) | RecordScope<ClassificationRule>  $scope
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>> & CollectionResolver<ClassificationRule>
     */
    public static function manyInScope(callable|RecordScope $scope): ClassificationRuleResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ClassificationRule>): mixed) | RecordScope<ClassificationRule>  $scope
     * @return ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>> & PaginatorResolver<ClassificationRule>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ClassificationRuleResolver&PaginatorResolver {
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
     * A resolver of ClassificationRule records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ClassificationRule>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ClassificationRule>
     */
    public static function modelClass(): string
    {
        return ClassificationRule::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ClassificationRule::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ClassificationRule::class);
    }

    /**
     * @param  Closure(JournalBuilder<ClassificationRule>): ClassificationRule  $read
     * @return ClassificationRuleResolver<ClassificationRule>&RecordResolver<ClassificationRule>
     */
    protected static function makeRecord(Closure $read): ClassificationRuleResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ClassificationRuleResolver<ClassificationRule>
             *
             * @implements RecordResolver<ClassificationRule>
             */
            class extends ClassificationRuleResolver implements RecordResolver
            {
                final public function resolve(): ClassificationRule
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ClassificationRule>): Option<ClassificationRule>  $read
     * @return ClassificationRuleResolver<Option<ClassificationRule>>&OptionResolver<ClassificationRule>
     */
    protected static function makeOption(Closure $read): ClassificationRuleResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ClassificationRuleResolver<Option<ClassificationRule>>
             *
             * @implements OptionResolver<ClassificationRule>
             */
            class extends ClassificationRuleResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ClassificationRule>): Collection<int, ClassificationRule>  $read
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>>&CollectionResolver<ClassificationRule>
     */
    protected static function makeCollection(Closure $read): ClassificationRuleResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ClassificationRuleResolver<Collection<int, ClassificationRule>>
             *
             * @implements CollectionResolver<ClassificationRule>
             */
            class extends ClassificationRuleResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ClassificationRule>): LengthAwarePaginator<int, ClassificationRule>  $read
     * @return ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>>&PaginatorResolver<ClassificationRule>
     */
    protected static function makePaginator(Closure $read): ClassificationRuleResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>>
             *
             * @implements PaginatorResolver<ClassificationRule>
             */
            class extends ClassificationRuleResolver implements PaginatorResolver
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
        $query = $this->readQuery(ClassificationRule::query());

        return $this->readFrom($query);
    }
}
