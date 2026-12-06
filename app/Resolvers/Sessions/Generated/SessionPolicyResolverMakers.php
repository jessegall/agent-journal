<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Sessions\Models\SessionPolicy;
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
 * The standard makers of SessionPolicyResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SessionPolicy>
 *
 * @phpstan-type SessionPolicyRecordResult SessionPolicyResolver<SessionPolicy>&RecordResolver<SessionPolicy>
 * @phpstan-type SessionPolicyOptionResult SessionPolicyResolver<Option<SessionPolicy>>&OptionResolver<SessionPolicy>
 * @phpstan-type SessionPolicyCollectionResult SessionPolicyResolver<Collection<int, SessionPolicy>>&CollectionResolver<SessionPolicy>
 * @phpstan-type SessionPolicyPaginatorResult SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>>&PaginatorResolver<SessionPolicy>
 */
trait SessionPolicyResolverMakers
{
    /**
     * @use ResolvesRecords<SessionPolicy, SessionPolicyRecordResult, SessionPolicyOptionResult, SessionPolicyCollectionResult, SessionPolicyPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>
     */
    protected static function scopeOneById(string $id): SessionPolicyResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>
     */
    protected static function scopeOptionalById(string $id): SessionPolicyResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>
     */
    protected static function scopeManyById(string ...$ids): SessionPolicyResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SessionPolicyResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SessionPolicy>): mixed) | RecordScope<SessionPolicy>  $scope
     * @return SessionPolicyResolver<SessionPolicy> & RecordResolver<SessionPolicy>
     */
    public static function oneInScope(callable|RecordScope $scope): SessionPolicyResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionPolicy>): mixed) | RecordScope<SessionPolicy>  $scope
     * @return SessionPolicyResolver<Option<SessionPolicy>> & OptionResolver<SessionPolicy>
     */
    public static function optionalInScope(callable|RecordScope $scope): SessionPolicyResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionPolicy>): mixed) | RecordScope<SessionPolicy>  $scope
     * @return SessionPolicyResolver<Collection<int, SessionPolicy>> & CollectionResolver<SessionPolicy>
     */
    public static function manyInScope(callable|RecordScope $scope): SessionPolicyResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionPolicy>): mixed) | RecordScope<SessionPolicy>  $scope
     * @return SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>> & PaginatorResolver<SessionPolicy>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SessionPolicyResolver&PaginatorResolver {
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
     * A resolver of SessionPolicy records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SessionPolicy>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SessionPolicy>
     */
    public static function modelClass(): string
    {
        return SessionPolicy::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SessionPolicy::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SessionPolicy::class);
    }

    /**
     * @param  Closure(JournalBuilder<SessionPolicy>): SessionPolicy  $read
     * @return SessionPolicyResolver<SessionPolicy>&RecordResolver<SessionPolicy>
     */
    protected static function makeRecord(Closure $read): SessionPolicyResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SessionPolicyResolver<SessionPolicy>
             *
             * @implements RecordResolver<SessionPolicy>
             */
            class extends SessionPolicyResolver implements RecordResolver
            {
                final public function resolve(): SessionPolicy
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionPolicy>): Option<SessionPolicy>  $read
     * @return SessionPolicyResolver<Option<SessionPolicy>>&OptionResolver<SessionPolicy>
     */
    protected static function makeOption(Closure $read): SessionPolicyResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SessionPolicyResolver<Option<SessionPolicy>>
             *
             * @implements OptionResolver<SessionPolicy>
             */
            class extends SessionPolicyResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionPolicy>): Collection<int, SessionPolicy>  $read
     * @return SessionPolicyResolver<Collection<int, SessionPolicy>>&CollectionResolver<SessionPolicy>
     */
    protected static function makeCollection(Closure $read): SessionPolicyResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SessionPolicyResolver<Collection<int, SessionPolicy>>
             *
             * @implements CollectionResolver<SessionPolicy>
             */
            class extends SessionPolicyResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionPolicy>): LengthAwarePaginator<int, SessionPolicy>  $read
     * @return SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>>&PaginatorResolver<SessionPolicy>
     */
    protected static function makePaginator(Closure $read): SessionPolicyResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SessionPolicyResolver<LengthAwarePaginator<int, SessionPolicy>>
             *
             * @implements PaginatorResolver<SessionPolicy>
             */
            class extends SessionPolicyResolver implements PaginatorResolver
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
        $query = $this->readQuery(SessionPolicy::query());

        return $this->readFrom($query);
    }
}
