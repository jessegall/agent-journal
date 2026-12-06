<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\OutputAssessment;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\OutputAssessmentResolver;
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
 * The standard makers of OutputAssessmentResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<OutputAssessment>
 *
 * @phpstan-type OutputAssessmentRecordResult OutputAssessmentResolver<OutputAssessment>&RecordResolver<OutputAssessment>
 * @phpstan-type OutputAssessmentOptionResult OutputAssessmentResolver<Option<OutputAssessment>>&OptionResolver<OutputAssessment>
 * @phpstan-type OutputAssessmentCollectionResult OutputAssessmentResolver<Collection<int, OutputAssessment>>&CollectionResolver<OutputAssessment>
 * @phpstan-type OutputAssessmentPaginatorResult OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>>&PaginatorResolver<OutputAssessment>
 */
trait OutputAssessmentResolverMakers
{
    /**
     * @use ResolvesRecords<OutputAssessment, OutputAssessmentRecordResult, OutputAssessmentOptionResult, OutputAssessmentCollectionResult, OutputAssessmentPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>
     */
    protected static function scopeOneById(string $id): OutputAssessmentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>
     */
    protected static function scopeOptionalById(string $id): OutputAssessmentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>
     */
    protected static function scopeManyById(string ...$ids): OutputAssessmentResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): OutputAssessmentResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<OutputAssessment>): mixed) | RecordScope<OutputAssessment>  $scope
     * @return OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>
     */
    public static function oneInScope(callable|RecordScope $scope): OutputAssessmentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputAssessment>): mixed) | RecordScope<OutputAssessment>  $scope
     * @return OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>
     */
    public static function optionalInScope(callable|RecordScope $scope): OutputAssessmentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputAssessment>): mixed) | RecordScope<OutputAssessment>  $scope
     * @return OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>
     */
    public static function manyInScope(callable|RecordScope $scope): OutputAssessmentResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputAssessment>): mixed) | RecordScope<OutputAssessment>  $scope
     * @return OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): OutputAssessmentResolver&PaginatorResolver {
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
     * A resolver of OutputAssessment records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<OutputAssessment>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<OutputAssessment>
     */
    public static function modelClass(): string
    {
        return OutputAssessment::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(OutputAssessment::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(OutputAssessment::class);
    }

    /**
     * @param  Closure(JournalBuilder<OutputAssessment>): OutputAssessment  $read
     * @return OutputAssessmentResolver<OutputAssessment>&RecordResolver<OutputAssessment>
     */
    protected static function makeRecord(Closure $read): OutputAssessmentResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends OutputAssessmentResolver<OutputAssessment>
             *
             * @implements RecordResolver<OutputAssessment>
             */
            class extends OutputAssessmentResolver implements RecordResolver
            {
                final public function resolve(): OutputAssessment
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputAssessment>): Option<OutputAssessment>  $read
     * @return OutputAssessmentResolver<Option<OutputAssessment>>&OptionResolver<OutputAssessment>
     */
    protected static function makeOption(Closure $read): OutputAssessmentResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends OutputAssessmentResolver<Option<OutputAssessment>>
             *
             * @implements OptionResolver<OutputAssessment>
             */
            class extends OutputAssessmentResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputAssessment>): Collection<int, OutputAssessment>  $read
     * @return OutputAssessmentResolver<Collection<int, OutputAssessment>>&CollectionResolver<OutputAssessment>
     */
    protected static function makeCollection(Closure $read): OutputAssessmentResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends OutputAssessmentResolver<Collection<int, OutputAssessment>>
             *
             * @implements CollectionResolver<OutputAssessment>
             */
            class extends OutputAssessmentResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputAssessment>): LengthAwarePaginator<int, OutputAssessment>  $read
     * @return OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>>&PaginatorResolver<OutputAssessment>
     */
    protected static function makePaginator(Closure $read): OutputAssessmentResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>>
             *
             * @implements PaginatorResolver<OutputAssessment>
             */
            class extends OutputAssessmentResolver implements PaginatorResolver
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
        $query = $this->readQuery(OutputAssessment::query());

        return $this->readFrom($query);
    }
}
