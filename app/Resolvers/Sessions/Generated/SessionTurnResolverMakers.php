<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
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
 * The standard makers of SessionTurnResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SessionTurn>
 *
 * @phpstan-type SessionTurnRecordResult SessionTurnResolver<SessionTurn>&RecordResolver<SessionTurn>
 * @phpstan-type SessionTurnOptionResult SessionTurnResolver<Option<SessionTurn>>&OptionResolver<SessionTurn>
 * @phpstan-type SessionTurnCollectionResult SessionTurnResolver<Collection<int, SessionTurn>>&CollectionResolver<SessionTurn>
 * @phpstan-type SessionTurnPaginatorResult SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>&PaginatorResolver<SessionTurn>
 */
trait SessionTurnResolverMakers
{
    /**
     * @use ResolvesRecords<SessionTurn, SessionTurnRecordResult, SessionTurnOptionResult, SessionTurnCollectionResult, SessionTurnPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>
     */
    protected static function scopeOneById(string $id): SessionTurnResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>
     */
    protected static function scopeOptionalById(string $id): SessionTurnResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>
     */
    protected static function scopeManyById(string ...$ids): SessionTurnResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SessionTurnResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>
     */
    public static function oneInScope(callable|RecordScope $scope): SessionTurnResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>
     */
    public static function optionalInScope(callable|RecordScope $scope): SessionTurnResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>
     */
    public static function manyInScope(callable|RecordScope $scope): SessionTurnResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SessionTurnResolver&PaginatorResolver {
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
     * A resolver of SessionTurn records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SessionTurn>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SessionTurn>
     */
    public static function modelClass(): string
    {
        return SessionTurn::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SessionTurn::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SessionTurn::class);
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): SessionTurn  $read
     * @return SessionTurnResolver<SessionTurn>&RecordResolver<SessionTurn>
     */
    protected static function makeRecord(Closure $read): SessionTurnResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SessionTurnResolver<SessionTurn>
             *
             * @implements RecordResolver<SessionTurn>
             */
            class extends SessionTurnResolver implements RecordResolver
            {
                final public function resolve(): SessionTurn
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): Option<SessionTurn>  $read
     * @return SessionTurnResolver<Option<SessionTurn>>&OptionResolver<SessionTurn>
     */
    protected static function makeOption(Closure $read): SessionTurnResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SessionTurnResolver<Option<SessionTurn>>
             *
             * @implements OptionResolver<SessionTurn>
             */
            class extends SessionTurnResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): Collection<int, SessionTurn>  $read
     * @return SessionTurnResolver<Collection<int, SessionTurn>>&CollectionResolver<SessionTurn>
     */
    protected static function makeCollection(Closure $read): SessionTurnResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SessionTurnResolver<Collection<int, SessionTurn>>
             *
             * @implements CollectionResolver<SessionTurn>
             */
            class extends SessionTurnResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): LengthAwarePaginator<int, SessionTurn>  $read
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>&PaginatorResolver<SessionTurn>
     */
    protected static function makePaginator(Closure $read): SessionTurnResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>
             *
             * @implements PaginatorResolver<SessionTurn>
             */
            class extends SessionTurnResolver implements PaginatorResolver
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
        $query = $this->readQuery(SessionTurn::query());

        return $this->readFrom($query);
    }
}
