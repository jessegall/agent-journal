<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\Project;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\ProjectResolver;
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
 * The standard makers of ProjectResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Project>
 *
 * @phpstan-type ProjectRecordResult ProjectResolver<Project>&RecordResolver<Project>
 * @phpstan-type ProjectOptionResult ProjectResolver<Option<Project>>&OptionResolver<Project>
 * @phpstan-type ProjectCollectionResult ProjectResolver<Collection<int, Project>>&CollectionResolver<Project>
 * @phpstan-type ProjectPaginatorResult ProjectResolver<LengthAwarePaginator<int, Project>>&PaginatorResolver<Project>
 */
trait ProjectResolverMakers
{
    /**
     * @use ResolvesRecords<Project, ProjectRecordResult, ProjectOptionResult, ProjectCollectionResult, ProjectPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProjectResolver<Project> & RecordResolver<Project>
     */
    protected static function scopeOneById(string $id): ProjectResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProjectResolver<Option<Project>> & OptionResolver<Project>
     */
    protected static function scopeOptionalById(string $id): ProjectResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>
     */
    protected static function scopeManyById(string ...$ids): ProjectResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProjectResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Project>): mixed) | RecordScope<Project>  $scope
     * @return ProjectResolver<Project> & RecordResolver<Project>
     */
    public static function oneInScope(callable|RecordScope $scope): ProjectResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Project>): mixed) | RecordScope<Project>  $scope
     * @return ProjectResolver<Option<Project>> & OptionResolver<Project>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProjectResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Project>): mixed) | RecordScope<Project>  $scope
     * @return ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>
     */
    public static function manyInScope(callable|RecordScope $scope): ProjectResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Project>): mixed) | RecordScope<Project>  $scope
     * @return ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProjectResolver&PaginatorResolver {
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
     * The read is given the Project records the caller may read.
     *
     * @param  Closure(JournalBuilder<Project>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<Project>
     */
    public static function modelClass(): string
    {
        return Project::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Project::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Project::class);
    }

    /**
     * @param  Closure(JournalBuilder<Project>): Project  $read
     * @return ProjectResolver<Project>&RecordResolver<Project>
     */
    protected static function makeRecord(Closure $read): ProjectResolver&RecordResolver
    {
        return new
            /**
             * @extends ProjectResolver<Project>
             *
             * @implements RecordResolver<Project>
             */
            class($read) extends ProjectResolver implements RecordResolver
            {
                final public function resolve(): Project
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Project>): Option<Project>  $read
     * @return ProjectResolver<Option<Project>>&OptionResolver<Project>
     */
    protected static function makeOption(Closure $read): ProjectResolver&OptionResolver
    {
        return new
            /**
             * @extends ProjectResolver<Option<Project>>
             *
             * @implements OptionResolver<Project>
             */
            class($read) extends ProjectResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Project>): Collection<int, Project>  $read
     * @return ProjectResolver<Collection<int, Project>>&CollectionResolver<Project>
     */
    protected static function makeCollection(Closure $read): ProjectResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProjectResolver<Collection<int, Project>>
             *
             * @implements CollectionResolver<Project>
             */
            class($read) extends ProjectResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Project>): LengthAwarePaginator<int, Project>  $read
     * @return ProjectResolver<LengthAwarePaginator<int, Project>>&PaginatorResolver<Project>
     */
    protected static function makePaginator(Closure $read): ProjectResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProjectResolver<LengthAwarePaginator<int, Project>>
             *
             * @implements PaginatorResolver<Project>
             */
            class($read) extends ProjectResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(Project::query());

        return ($this->read)($query);
    }
}
