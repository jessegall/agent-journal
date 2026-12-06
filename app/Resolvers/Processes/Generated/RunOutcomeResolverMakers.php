<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\RunOutcome;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\RunOutcomeResolver;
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
 * The standard makers of RunOutcomeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RunOutcome>
 *
 * @phpstan-type RunOutcomeRecordResult RunOutcomeResolver<RunOutcome>&RecordResolver<RunOutcome>
 * @phpstan-type RunOutcomeOptionResult RunOutcomeResolver<Option<RunOutcome>>&OptionResolver<RunOutcome>
 * @phpstan-type RunOutcomeCollectionResult RunOutcomeResolver<Collection<int, RunOutcome>>&CollectionResolver<RunOutcome>
 * @phpstan-type RunOutcomePaginatorResult RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>>&PaginatorResolver<RunOutcome>
 */
trait RunOutcomeResolverMakers
{
    /**
     * @use ResolvesRecords<RunOutcome, RunOutcomeRecordResult, RunOutcomeOptionResult, RunOutcomeCollectionResult, RunOutcomePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>
     */
    protected static function scopeOneById(string $id): RunOutcomeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>
     */
    protected static function scopeOptionalById(string $id): RunOutcomeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>
     */
    protected static function scopeManyById(string ...$ids): RunOutcomeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RunOutcomeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<RunOutcome>): mixed) | RecordScope<RunOutcome>  $scope
     * @return RunOutcomeResolver<RunOutcome> & RecordResolver<RunOutcome>
     */
    public static function oneInScope(callable|RecordScope $scope): RunOutcomeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RunOutcome>): mixed) | RecordScope<RunOutcome>  $scope
     * @return RunOutcomeResolver<Option<RunOutcome>> & OptionResolver<RunOutcome>
     */
    public static function optionalInScope(callable|RecordScope $scope): RunOutcomeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RunOutcome>): mixed) | RecordScope<RunOutcome>  $scope
     * @return RunOutcomeResolver<Collection<int, RunOutcome>> & CollectionResolver<RunOutcome>
     */
    public static function manyInScope(callable|RecordScope $scope): RunOutcomeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RunOutcome>): mixed) | RecordScope<RunOutcome>  $scope
     * @return RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>> & PaginatorResolver<RunOutcome>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RunOutcomeResolver&PaginatorResolver {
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
     * A resolver of RunOutcome records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RunOutcome>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RunOutcome>
     */
    public static function modelClass(): string
    {
        return RunOutcome::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RunOutcome::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RunOutcome::class);
    }

    /**
     * @param  Closure(JournalBuilder<RunOutcome>): RunOutcome  $read
     * @return RunOutcomeResolver<RunOutcome>&RecordResolver<RunOutcome>
     */
    protected static function makeRecord(Closure $read): RunOutcomeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RunOutcomeResolver<RunOutcome>
             *
             * @implements RecordResolver<RunOutcome>
             */
            class extends RunOutcomeResolver implements RecordResolver
            {
                final public function resolve(): RunOutcome
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RunOutcome>): Option<RunOutcome>  $read
     * @return RunOutcomeResolver<Option<RunOutcome>>&OptionResolver<RunOutcome>
     */
    protected static function makeOption(Closure $read): RunOutcomeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RunOutcomeResolver<Option<RunOutcome>>
             *
             * @implements OptionResolver<RunOutcome>
             */
            class extends RunOutcomeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RunOutcome>): Collection<int, RunOutcome>  $read
     * @return RunOutcomeResolver<Collection<int, RunOutcome>>&CollectionResolver<RunOutcome>
     */
    protected static function makeCollection(Closure $read): RunOutcomeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RunOutcomeResolver<Collection<int, RunOutcome>>
             *
             * @implements CollectionResolver<RunOutcome>
             */
            class extends RunOutcomeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RunOutcome>): LengthAwarePaginator<int, RunOutcome>  $read
     * @return RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>>&PaginatorResolver<RunOutcome>
     */
    protected static function makePaginator(Closure $read): RunOutcomeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RunOutcomeResolver<LengthAwarePaginator<int, RunOutcome>>
             *
             * @implements PaginatorResolver<RunOutcome>
             */
            class extends RunOutcomeResolver implements PaginatorResolver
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
        $query = $this->readQuery(RunOutcome::query());

        return $this->readFrom($query);
    }
}
