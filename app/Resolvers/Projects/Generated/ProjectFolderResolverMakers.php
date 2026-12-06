<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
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
 * The standard makers of ProjectFolderResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProjectFolder>
 *
 * @phpstan-type ProjectFolderRecordResult ProjectFolderResolver<ProjectFolder>&RecordResolver<ProjectFolder>
 * @phpstan-type ProjectFolderOptionResult ProjectFolderResolver<Option<ProjectFolder>>&OptionResolver<ProjectFolder>
 * @phpstan-type ProjectFolderCollectionResult ProjectFolderResolver<Collection<int, ProjectFolder>>&CollectionResolver<ProjectFolder>
 * @phpstan-type ProjectFolderPaginatorResult ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>>&PaginatorResolver<ProjectFolder>
 */
trait ProjectFolderResolverMakers
{
    /**
     * @use ResolvesRecords<ProjectFolder, ProjectFolderRecordResult, ProjectFolderOptionResult, ProjectFolderCollectionResult, ProjectFolderPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>
     */
    protected static function scopeOneById(string $id): ProjectFolderResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>
     */
    protected static function scopeOptionalById(string $id): ProjectFolderResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>
     */
    protected static function scopeManyById(string ...$ids): ProjectFolderResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProjectFolderResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectFolder>): mixed) | RecordScope<ProjectFolder>  $scope
     * @return ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>
     */
    public static function oneInScope(callable|RecordScope $scope): ProjectFolderResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectFolder>): mixed) | RecordScope<ProjectFolder>  $scope
     * @return ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProjectFolderResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectFolder>): mixed) | RecordScope<ProjectFolder>  $scope
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>
     */
    public static function manyInScope(callable|RecordScope $scope): ProjectFolderResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectFolder>): mixed) | RecordScope<ProjectFolder>  $scope
     * @return ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProjectFolderResolver&PaginatorResolver {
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
     * A resolver of ProjectFolder records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProjectFolder>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProjectFolder>
     */
    public static function modelClass(): string
    {
        return ProjectFolder::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProjectFolder::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProjectFolder::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectFolder>): ProjectFolder  $read
     * @return ProjectFolderResolver<ProjectFolder>&RecordResolver<ProjectFolder>
     */
    protected static function makeRecord(Closure $read): ProjectFolderResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProjectFolderResolver<ProjectFolder>
             *
             * @implements RecordResolver<ProjectFolder>
             */
            class extends ProjectFolderResolver implements RecordResolver
            {
                final public function resolve(): ProjectFolder
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectFolder>): Option<ProjectFolder>  $read
     * @return ProjectFolderResolver<Option<ProjectFolder>>&OptionResolver<ProjectFolder>
     */
    protected static function makeOption(Closure $read): ProjectFolderResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProjectFolderResolver<Option<ProjectFolder>>
             *
             * @implements OptionResolver<ProjectFolder>
             */
            class extends ProjectFolderResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectFolder>): Collection<int, ProjectFolder>  $read
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>>&CollectionResolver<ProjectFolder>
     */
    protected static function makeCollection(Closure $read): ProjectFolderResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProjectFolderResolver<Collection<int, ProjectFolder>>
             *
             * @implements CollectionResolver<ProjectFolder>
             */
            class extends ProjectFolderResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectFolder>): LengthAwarePaginator<int, ProjectFolder>  $read
     * @return ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>>&PaginatorResolver<ProjectFolder>
     */
    protected static function makePaginator(Closure $read): ProjectFolderResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>>
             *
             * @implements PaginatorResolver<ProjectFolder>
             */
            class extends ProjectFolderResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProjectFolder::query());

        return $this->readFrom($query);
    }
}
