<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Sessions\Models\SessionSwitch;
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
 * The standard makers of SessionSwitchResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SessionSwitch>
 *
 * @phpstan-type SessionSwitchRecordResult SessionSwitchResolver<SessionSwitch>&RecordResolver<SessionSwitch>
 * @phpstan-type SessionSwitchOptionResult SessionSwitchResolver<Option<SessionSwitch>>&OptionResolver<SessionSwitch>
 * @phpstan-type SessionSwitchCollectionResult SessionSwitchResolver<Collection<int, SessionSwitch>>&CollectionResolver<SessionSwitch>
 * @phpstan-type SessionSwitchPaginatorResult SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>>&PaginatorResolver<SessionSwitch>
 */
trait SessionSwitchResolverMakers
{
    /**
     * @use ResolvesRecords<SessionSwitch, SessionSwitchRecordResult, SessionSwitchOptionResult, SessionSwitchCollectionResult, SessionSwitchPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>
     */
    protected static function scopeOneById(string $id): SessionSwitchResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>
     */
    protected static function scopeOptionalById(string $id): SessionSwitchResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>
     */
    protected static function scopeManyById(string ...$ids): SessionSwitchResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SessionSwitchResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SessionSwitch>): mixed) | RecordScope<SessionSwitch>  $scope
     * @return SessionSwitchResolver<SessionSwitch> & RecordResolver<SessionSwitch>
     */
    public static function oneInScope(callable|RecordScope $scope): SessionSwitchResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionSwitch>): mixed) | RecordScope<SessionSwitch>  $scope
     * @return SessionSwitchResolver<Option<SessionSwitch>> & OptionResolver<SessionSwitch>
     */
    public static function optionalInScope(callable|RecordScope $scope): SessionSwitchResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionSwitch>): mixed) | RecordScope<SessionSwitch>  $scope
     * @return SessionSwitchResolver<Collection<int, SessionSwitch>> & CollectionResolver<SessionSwitch>
     */
    public static function manyInScope(callable|RecordScope $scope): SessionSwitchResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionSwitch>): mixed) | RecordScope<SessionSwitch>  $scope
     * @return SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>> & PaginatorResolver<SessionSwitch>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SessionSwitchResolver&PaginatorResolver {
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
     * A resolver of SessionSwitch records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SessionSwitch>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SessionSwitch>
     */
    public static function modelClass(): string
    {
        return SessionSwitch::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SessionSwitch::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SessionSwitch::class);
    }

    /**
     * @param  Closure(JournalBuilder<SessionSwitch>): SessionSwitch  $read
     * @return SessionSwitchResolver<SessionSwitch>&RecordResolver<SessionSwitch>
     */
    protected static function makeRecord(Closure $read): SessionSwitchResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SessionSwitchResolver<SessionSwitch>
             *
             * @implements RecordResolver<SessionSwitch>
             */
            class extends SessionSwitchResolver implements RecordResolver
            {
                final public function resolve(): SessionSwitch
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionSwitch>): Option<SessionSwitch>  $read
     * @return SessionSwitchResolver<Option<SessionSwitch>>&OptionResolver<SessionSwitch>
     */
    protected static function makeOption(Closure $read): SessionSwitchResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SessionSwitchResolver<Option<SessionSwitch>>
             *
             * @implements OptionResolver<SessionSwitch>
             */
            class extends SessionSwitchResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionSwitch>): Collection<int, SessionSwitch>  $read
     * @return SessionSwitchResolver<Collection<int, SessionSwitch>>&CollectionResolver<SessionSwitch>
     */
    protected static function makeCollection(Closure $read): SessionSwitchResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SessionSwitchResolver<Collection<int, SessionSwitch>>
             *
             * @implements CollectionResolver<SessionSwitch>
             */
            class extends SessionSwitchResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SessionSwitch>): LengthAwarePaginator<int, SessionSwitch>  $read
     * @return SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>>&PaginatorResolver<SessionSwitch>
     */
    protected static function makePaginator(Closure $read): SessionSwitchResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SessionSwitchResolver<LengthAwarePaginator<int, SessionSwitch>>
             *
             * @implements PaginatorResolver<SessionSwitch>
             */
            class extends SessionSwitchResolver implements PaginatorResolver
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
        $query = $this->readQuery(SessionSwitch::query());

        return $this->readFrom($query);
    }
}
