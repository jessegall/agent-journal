<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Models\ScriptTemplate;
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
 * The standard makers of ScriptTemplateResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ScriptTemplate>
 *
 * @phpstan-type ScriptTemplateRecordResult ScriptTemplateResolver<ScriptTemplate>&RecordResolver<ScriptTemplate>
 * @phpstan-type ScriptTemplateOptionResult ScriptTemplateResolver<Option<ScriptTemplate>>&OptionResolver<ScriptTemplate>
 * @phpstan-type ScriptTemplateCollectionResult ScriptTemplateResolver<Collection<int, ScriptTemplate>>&CollectionResolver<ScriptTemplate>
 * @phpstan-type ScriptTemplatePaginatorResult ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>>&PaginatorResolver<ScriptTemplate>
 */
trait ScriptTemplateResolverMakers
{
    /**
     * @use ResolvesRecords<ScriptTemplate, ScriptTemplateRecordResult, ScriptTemplateOptionResult, ScriptTemplateCollectionResult, ScriptTemplatePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ScriptTemplateResolver<ScriptTemplate> & RecordResolver<ScriptTemplate>
     */
    protected static function scopeOneById(string $id): ScriptTemplateResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ScriptTemplateResolver<Option<ScriptTemplate>> & OptionResolver<ScriptTemplate>
     */
    protected static function scopeOptionalById(string $id): ScriptTemplateResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ScriptTemplateResolver<Collection<int, ScriptTemplate>> & CollectionResolver<ScriptTemplate>
     */
    protected static function scopeManyById(string ...$ids): ScriptTemplateResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>> & PaginatorResolver<ScriptTemplate>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ScriptTemplateResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTemplate>): mixed) | RecordScope<ScriptTemplate>  $scope
     * @return ScriptTemplateResolver<ScriptTemplate> & RecordResolver<ScriptTemplate>
     */
    public static function oneInScope(callable|RecordScope $scope): ScriptTemplateResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTemplate>): mixed) | RecordScope<ScriptTemplate>  $scope
     * @return ScriptTemplateResolver<Option<ScriptTemplate>> & OptionResolver<ScriptTemplate>
     */
    public static function optionalInScope(callable|RecordScope $scope): ScriptTemplateResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTemplate>): mixed) | RecordScope<ScriptTemplate>  $scope
     * @return ScriptTemplateResolver<Collection<int, ScriptTemplate>> & CollectionResolver<ScriptTemplate>
     */
    public static function manyInScope(callable|RecordScope $scope): ScriptTemplateResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTemplate>): mixed) | RecordScope<ScriptTemplate>  $scope
     * @return ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>> & PaginatorResolver<ScriptTemplate>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ScriptTemplateResolver&PaginatorResolver {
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
     * A resolver of ScriptTemplate records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ScriptTemplate>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ScriptTemplate::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ScriptTemplate::class);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTemplate>): ScriptTemplate  $read
     * @return ScriptTemplateResolver<ScriptTemplate>&RecordResolver<ScriptTemplate>
     */
    protected static function makeRecord(Closure $read): ScriptTemplateResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ScriptTemplateResolver<ScriptTemplate>
             *
             * @implements RecordResolver<ScriptTemplate>
             */
            class extends ScriptTemplateResolver implements RecordResolver
            {
                final public function resolve(): ScriptTemplate
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTemplate>): Option<ScriptTemplate>  $read
     * @return ScriptTemplateResolver<Option<ScriptTemplate>>&OptionResolver<ScriptTemplate>
     */
    protected static function makeOption(Closure $read): ScriptTemplateResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ScriptTemplateResolver<Option<ScriptTemplate>>
             *
             * @implements OptionResolver<ScriptTemplate>
             */
            class extends ScriptTemplateResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTemplate>): Collection<int, ScriptTemplate>  $read
     * @return ScriptTemplateResolver<Collection<int, ScriptTemplate>>&CollectionResolver<ScriptTemplate>
     */
    protected static function makeCollection(Closure $read): ScriptTemplateResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ScriptTemplateResolver<Collection<int, ScriptTemplate>>
             *
             * @implements CollectionResolver<ScriptTemplate>
             */
            class extends ScriptTemplateResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTemplate>): LengthAwarePaginator<int, ScriptTemplate>  $read
     * @return ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>>&PaginatorResolver<ScriptTemplate>
     */
    protected static function makePaginator(Closure $read): ScriptTemplateResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>>
             *
             * @implements PaginatorResolver<ScriptTemplate>
             */
            class extends ScriptTemplateResolver implements PaginatorResolver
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
        $query = $this->readQuery(ScriptTemplate::query());

        return $this->readFrom($query);
    }
}
