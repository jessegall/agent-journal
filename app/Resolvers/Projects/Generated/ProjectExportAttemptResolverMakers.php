<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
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
 * The standard makers of ProjectExportAttemptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProjectExportAttempt>
 *
 * @phpstan-type ProjectExportAttemptRecordResult ProjectExportAttemptResolver<ProjectExportAttempt>&RecordResolver<ProjectExportAttempt>
 * @phpstan-type ProjectExportAttemptOptionResult ProjectExportAttemptResolver<Option<ProjectExportAttempt>>&OptionResolver<ProjectExportAttempt>
 * @phpstan-type ProjectExportAttemptCollectionResult ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>&CollectionResolver<ProjectExportAttempt>
 * @phpstan-type ProjectExportAttemptPaginatorResult ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>>&PaginatorResolver<ProjectExportAttempt>
 */
trait ProjectExportAttemptResolverMakers
{
    /**
     * @use ResolvesRecords<ProjectExportAttempt, ProjectExportAttemptRecordResult, ProjectExportAttemptOptionResult, ProjectExportAttemptCollectionResult, ProjectExportAttemptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>
     */
    protected static function scopeOneById(string $id): ProjectExportAttemptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>
     */
    protected static function scopeOptionalById(string $id): ProjectExportAttemptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>
     */
    protected static function scopeManyById(string ...$ids): ProjectExportAttemptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProjectExportAttemptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectExportAttempt>): mixed) | RecordScope<ProjectExportAttempt>  $scope
     * @return ProjectExportAttemptResolver<ProjectExportAttempt> & RecordResolver<ProjectExportAttempt>
     */
    public static function oneInScope(callable|RecordScope $scope): ProjectExportAttemptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectExportAttempt>): mixed) | RecordScope<ProjectExportAttempt>  $scope
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>> & OptionResolver<ProjectExportAttempt>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProjectExportAttemptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectExportAttempt>): mixed) | RecordScope<ProjectExportAttempt>  $scope
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> & CollectionResolver<ProjectExportAttempt>
     */
    public static function manyInScope(callable|RecordScope $scope): ProjectExportAttemptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectExportAttempt>): mixed) | RecordScope<ProjectExportAttempt>  $scope
     * @return ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>> & PaginatorResolver<ProjectExportAttempt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProjectExportAttemptResolver&PaginatorResolver {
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
     * A resolver of ProjectExportAttempt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProjectExportAttempt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProjectExportAttempt>
     */
    public static function modelClass(): string
    {
        return ProjectExportAttempt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProjectExportAttempt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProjectExportAttempt::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectExportAttempt>): ProjectExportAttempt  $read
     * @return ProjectExportAttemptResolver<ProjectExportAttempt>&RecordResolver<ProjectExportAttempt>
     */
    protected static function makeRecord(Closure $read): ProjectExportAttemptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProjectExportAttemptResolver<ProjectExportAttempt>
             *
             * @implements RecordResolver<ProjectExportAttempt>
             */
            class extends ProjectExportAttemptResolver implements RecordResolver
            {
                final public function resolve(): ProjectExportAttempt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectExportAttempt>): Option<ProjectExportAttempt>  $read
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>>&OptionResolver<ProjectExportAttempt>
     */
    protected static function makeOption(Closure $read): ProjectExportAttemptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProjectExportAttemptResolver<Option<ProjectExportAttempt>>
             *
             * @implements OptionResolver<ProjectExportAttempt>
             */
            class extends ProjectExportAttemptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectExportAttempt>): Collection<int, ProjectExportAttempt>  $read
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>&CollectionResolver<ProjectExportAttempt>
     */
    protected static function makeCollection(Closure $read): ProjectExportAttemptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>
             *
             * @implements CollectionResolver<ProjectExportAttempt>
             */
            class extends ProjectExportAttemptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectExportAttempt>): LengthAwarePaginator<int, ProjectExportAttempt>  $read
     * @return ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>>&PaginatorResolver<ProjectExportAttempt>
     */
    protected static function makePaginator(Closure $read): ProjectExportAttemptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>>
             *
             * @implements PaginatorResolver<ProjectExportAttempt>
             */
            class extends ProjectExportAttemptResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProjectExportAttempt::query());

        return $this->readFrom($query);
    }
}
