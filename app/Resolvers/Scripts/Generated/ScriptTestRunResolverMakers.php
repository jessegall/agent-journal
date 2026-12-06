<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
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
 * The standard makers of ScriptTestRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ScriptTestRun>
 *
 * @phpstan-type ScriptTestRunRecordResult ScriptTestRunResolver<ScriptTestRun>&RecordResolver<ScriptTestRun>
 * @phpstan-type ScriptTestRunOptionResult ScriptTestRunResolver<Option<ScriptTestRun>>&OptionResolver<ScriptTestRun>
 * @phpstan-type ScriptTestRunCollectionResult ScriptTestRunResolver<Collection<int, ScriptTestRun>>&CollectionResolver<ScriptTestRun>
 * @phpstan-type ScriptTestRunPaginatorResult ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>>&PaginatorResolver<ScriptTestRun>
 */
trait ScriptTestRunResolverMakers
{
    /**
     * @use ResolvesRecords<ScriptTestRun, ScriptTestRunRecordResult, ScriptTestRunOptionResult, ScriptTestRunCollectionResult, ScriptTestRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ScriptTestRunResolver<ScriptTestRun> & RecordResolver<ScriptTestRun>
     */
    protected static function scopeOneById(string $id): ScriptTestRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ScriptTestRunResolver<Option<ScriptTestRun>> & OptionResolver<ScriptTestRun>
     */
    protected static function scopeOptionalById(string $id): ScriptTestRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>> & CollectionResolver<ScriptTestRun>
     */
    protected static function scopeManyById(string ...$ids): ScriptTestRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>> & PaginatorResolver<ScriptTestRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ScriptTestRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTestRun>): mixed) | RecordScope<ScriptTestRun>  $scope
     * @return ScriptTestRunResolver<ScriptTestRun> & RecordResolver<ScriptTestRun>
     */
    public static function oneInScope(callable|RecordScope $scope): ScriptTestRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTestRun>): mixed) | RecordScope<ScriptTestRun>  $scope
     * @return ScriptTestRunResolver<Option<ScriptTestRun>> & OptionResolver<ScriptTestRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): ScriptTestRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTestRun>): mixed) | RecordScope<ScriptTestRun>  $scope
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>> & CollectionResolver<ScriptTestRun>
     */
    public static function manyInScope(callable|RecordScope $scope): ScriptTestRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptTestRun>): mixed) | RecordScope<ScriptTestRun>  $scope
     * @return ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>> & PaginatorResolver<ScriptTestRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ScriptTestRunResolver&PaginatorResolver {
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
     * A resolver of ScriptTestRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ScriptTestRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ScriptTestRun>
     */
    public static function modelClass(): string
    {
        return ScriptTestRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ScriptTestRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ScriptTestRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTestRun>): ScriptTestRun  $read
     * @return ScriptTestRunResolver<ScriptTestRun>&RecordResolver<ScriptTestRun>
     */
    protected static function makeRecord(Closure $read): ScriptTestRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ScriptTestRunResolver<ScriptTestRun>
             *
             * @implements RecordResolver<ScriptTestRun>
             */
            class extends ScriptTestRunResolver implements RecordResolver
            {
                final public function resolve(): ScriptTestRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTestRun>): Option<ScriptTestRun>  $read
     * @return ScriptTestRunResolver<Option<ScriptTestRun>>&OptionResolver<ScriptTestRun>
     */
    protected static function makeOption(Closure $read): ScriptTestRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ScriptTestRunResolver<Option<ScriptTestRun>>
             *
             * @implements OptionResolver<ScriptTestRun>
             */
            class extends ScriptTestRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTestRun>): Collection<int, ScriptTestRun>  $read
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>>&CollectionResolver<ScriptTestRun>
     */
    protected static function makeCollection(Closure $read): ScriptTestRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ScriptTestRunResolver<Collection<int, ScriptTestRun>>
             *
             * @implements CollectionResolver<ScriptTestRun>
             */
            class extends ScriptTestRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptTestRun>): LengthAwarePaginator<int, ScriptTestRun>  $read
     * @return ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>>&PaginatorResolver<ScriptTestRun>
     */
    protected static function makePaginator(Closure $read): ScriptTestRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ScriptTestRunResolver<LengthAwarePaginator<int, ScriptTestRun>>
             *
             * @implements PaginatorResolver<ScriptTestRun>
             */
            class extends ScriptTestRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(ScriptTestRun::query());

        return $this->readFrom($query);
    }
}
