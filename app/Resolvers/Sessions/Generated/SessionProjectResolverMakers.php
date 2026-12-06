<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Models\SessionProject;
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
 * The standard makers of SessionProjectResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SessionProject>
 *
 * @phpstan-type SessionProjectRecordResult SessionProjectResolver<SessionProject>&RecordResolver<SessionProject>
 * @phpstan-type SessionProjectOptionResult SessionProjectResolver<Option<SessionProject>>&OptionResolver<SessionProject>
 * @phpstan-type SessionProjectCollectionResult SessionProjectResolver<Collection<int, SessionProject>>&CollectionResolver<SessionProject>
 * @phpstan-type SessionProjectPaginatorResult SessionProjectResolver<LengthAwarePaginator<int, SessionProject>>&PaginatorResolver<SessionProject>
 */
trait SessionProjectResolverMakers
{
    /**
     * @use ResolvesRecords<SessionProject, SessionProjectRecordResult, SessionProjectOptionResult, SessionProjectCollectionResult, SessionProjectPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SessionProjectResolver<SessionProject> & RecordResolver<SessionProject>
     */
    protected static function scopeOneById(string $id): SessionProjectResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionProjectResolver<Option<SessionProject>> & OptionResolver<SessionProject>
     */
    protected static function scopeOptionalById(string $id): SessionProjectResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionProjectResolver<Collection<int, SessionProject>> & CollectionResolver<SessionProject>
     */
    protected static function scopeManyById(string ...$ids): SessionProjectResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SessionProjectResolver<LengthAwarePaginator<int, SessionProject>> & PaginatorResolver<SessionProject>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SessionProjectResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SessionProject>): mixed) | RecordScope<SessionProject>  $scope
     * @return SessionProjectResolver<SessionProject> & RecordResolver<SessionProject>
     */
    public static function oneInScope(callable|RecordScope $scope): SessionProjectResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionProject>): mixed) | RecordScope<SessionProject>  $scope
     * @return SessionProjectResolver<Option<SessionProject>> & OptionResolver<SessionProject>
     */
    public static function optionalInScope(callable|RecordScope $scope): SessionProjectResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionProject>): mixed) | RecordScope<SessionProject>  $scope
     * @return SessionProjectResolver<Collection<int, SessionProject>> & CollectionResolver<SessionProject>
     */
    public static function manyInScope(callable|RecordScope $scope): SessionProjectResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionProject>): mixed) | RecordScope<SessionProject>  $scope
     * @return SessionProjectResolver<LengthAwarePaginator<int, SessionProject>> & PaginatorResolver<SessionProject>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SessionProjectResolver&PaginatorResolver {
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
     * A resolver of SessionProject records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SessionProject>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SessionProject>
     */
    public static function modelClass(): string
    {
        return SessionProject::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SessionProject::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SessionProject::class);
    }

    /**
     * @param  Closure(JournalBuilder<SessionProject>): SessionProject  $read
     * @return SessionProjectResolver<SessionProject>&RecordResolver<SessionProject>
     */
    protected static function makeRecord(Closure $read): SessionProjectResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SessionProjectResolver<SessionProject>
             *
             * @implements RecordResolver<SessionProject>
             */
            class extends SessionProjectResolver implements RecordResolver
            {
                final public function resolve(): SessionProject
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionProject>): Option<SessionProject>  $read
     * @return SessionProjectResolver<Option<SessionProject>>&OptionResolver<SessionProject>
     */
    protected static function makeOption(Closure $read): SessionProjectResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SessionProjectResolver<Option<SessionProject>>
             *
             * @implements OptionResolver<SessionProject>
             */
            class extends SessionProjectResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionProject>): Collection<int, SessionProject>  $read
     * @return SessionProjectResolver<Collection<int, SessionProject>>&CollectionResolver<SessionProject>
     */
    protected static function makeCollection(Closure $read): SessionProjectResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SessionProjectResolver<Collection<int, SessionProject>>
             *
             * @implements CollectionResolver<SessionProject>
             */
            class extends SessionProjectResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionProject>): LengthAwarePaginator<int, SessionProject>  $read
     * @return SessionProjectResolver<LengthAwarePaginator<int, SessionProject>>&PaginatorResolver<SessionProject>
     */
    protected static function makePaginator(Closure $read): SessionProjectResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SessionProjectResolver<LengthAwarePaginator<int, SessionProject>>
             *
             * @implements PaginatorResolver<SessionProject>
             */
            class extends SessionProjectResolver implements PaginatorResolver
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
        $query = $this->readQuery(SessionProject::query());

        return $this->readFrom($query);
    }
}
