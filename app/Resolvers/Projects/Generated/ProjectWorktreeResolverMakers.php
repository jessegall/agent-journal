<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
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
 * The standard makers of ProjectWorktreeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProjectWorktree>
 *
 * @phpstan-type ProjectWorktreeRecordResult ProjectWorktreeResolver<ProjectWorktree>&RecordResolver<ProjectWorktree>
 * @phpstan-type ProjectWorktreeOptionResult ProjectWorktreeResolver<Option<ProjectWorktree>>&OptionResolver<ProjectWorktree>
 * @phpstan-type ProjectWorktreeCollectionResult ProjectWorktreeResolver<Collection<int, ProjectWorktree>>&CollectionResolver<ProjectWorktree>
 * @phpstan-type ProjectWorktreePaginatorResult ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>>&PaginatorResolver<ProjectWorktree>
 */
trait ProjectWorktreeResolverMakers
{
    /**
     * @use ResolvesRecords<ProjectWorktree, ProjectWorktreeRecordResult, ProjectWorktreeOptionResult, ProjectWorktreeCollectionResult, ProjectWorktreePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>
     */
    protected static function scopeOneById(string $id): ProjectWorktreeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>
     */
    protected static function scopeOptionalById(string $id): ProjectWorktreeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>
     */
    protected static function scopeManyById(string ...$ids): ProjectWorktreeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProjectWorktreeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectWorktree>): mixed) | RecordScope<ProjectWorktree>  $scope
     * @return ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>
     */
    public static function oneInScope(callable|RecordScope $scope): ProjectWorktreeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectWorktree>): mixed) | RecordScope<ProjectWorktree>  $scope
     * @return ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProjectWorktreeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectWorktree>): mixed) | RecordScope<ProjectWorktree>  $scope
     * @return ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>
     */
    public static function manyInScope(callable|RecordScope $scope): ProjectWorktreeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProjectWorktree>): mixed) | RecordScope<ProjectWorktree>  $scope
     * @return ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProjectWorktreeResolver&PaginatorResolver {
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
     * A resolver of ProjectWorktree records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProjectWorktree>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProjectWorktree>
     */
    public static function modelClass(): string
    {
        return ProjectWorktree::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProjectWorktree::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProjectWorktree::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectWorktree>): ProjectWorktree  $read
     * @return ProjectWorktreeResolver<ProjectWorktree>&RecordResolver<ProjectWorktree>
     */
    protected static function makeRecord(Closure $read): ProjectWorktreeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProjectWorktreeResolver<ProjectWorktree>
             *
             * @implements RecordResolver<ProjectWorktree>
             */
            class extends ProjectWorktreeResolver implements RecordResolver
            {
                final public function resolve(): ProjectWorktree
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectWorktree>): Option<ProjectWorktree>  $read
     * @return ProjectWorktreeResolver<Option<ProjectWorktree>>&OptionResolver<ProjectWorktree>
     */
    protected static function makeOption(Closure $read): ProjectWorktreeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProjectWorktreeResolver<Option<ProjectWorktree>>
             *
             * @implements OptionResolver<ProjectWorktree>
             */
            class extends ProjectWorktreeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectWorktree>): Collection<int, ProjectWorktree>  $read
     * @return ProjectWorktreeResolver<Collection<int, ProjectWorktree>>&CollectionResolver<ProjectWorktree>
     */
    protected static function makeCollection(Closure $read): ProjectWorktreeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProjectWorktreeResolver<Collection<int, ProjectWorktree>>
             *
             * @implements CollectionResolver<ProjectWorktree>
             */
            class extends ProjectWorktreeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProjectWorktree>): LengthAwarePaginator<int, ProjectWorktree>  $read
     * @return ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>>&PaginatorResolver<ProjectWorktree>
     */
    protected static function makePaginator(Closure $read): ProjectWorktreeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>>
             *
             * @implements PaginatorResolver<ProjectWorktree>
             */
            class extends ProjectWorktreeResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProjectWorktree::query());

        return $this->readFrom($query);
    }
}
