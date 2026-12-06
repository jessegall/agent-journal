<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Generated;

use App\Notifications\Models\NotificationScope;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Notifications\NotificationScopeResolver;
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
 * The standard makers of NotificationScopeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<NotificationScope>
 *
 * @phpstan-type NotificationScopeRecordResult NotificationScopeResolver<NotificationScope>&RecordResolver<NotificationScope>
 * @phpstan-type NotificationScopeOptionResult NotificationScopeResolver<Option<NotificationScope>>&OptionResolver<NotificationScope>
 * @phpstan-type NotificationScopeCollectionResult NotificationScopeResolver<Collection<int, NotificationScope>>&CollectionResolver<NotificationScope>
 * @phpstan-type NotificationScopePaginatorResult NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>>&PaginatorResolver<NotificationScope>
 */
trait NotificationScopeResolverMakers
{
    /**
     * @use ResolvesRecords<NotificationScope, NotificationScopeRecordResult, NotificationScopeOptionResult, NotificationScopeCollectionResult, NotificationScopePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>
     */
    protected static function scopeOneById(string $id): NotificationScopeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>
     */
    protected static function scopeOptionalById(string $id): NotificationScopeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>
     */
    protected static function scopeManyById(string ...$ids): NotificationScopeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): NotificationScopeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationScope>): mixed) | RecordScope<NotificationScope>  $scope
     * @return NotificationScopeResolver<NotificationScope> & RecordResolver<NotificationScope>
     */
    public static function oneInScope(callable|RecordScope $scope): NotificationScopeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationScope>): mixed) | RecordScope<NotificationScope>  $scope
     * @return NotificationScopeResolver<Option<NotificationScope>> & OptionResolver<NotificationScope>
     */
    public static function optionalInScope(callable|RecordScope $scope): NotificationScopeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationScope>): mixed) | RecordScope<NotificationScope>  $scope
     * @return NotificationScopeResolver<Collection<int, NotificationScope>> & CollectionResolver<NotificationScope>
     */
    public static function manyInScope(callable|RecordScope $scope): NotificationScopeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationScope>): mixed) | RecordScope<NotificationScope>  $scope
     * @return NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>> & PaginatorResolver<NotificationScope>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): NotificationScopeResolver&PaginatorResolver {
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
     * A resolver of NotificationScope records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<NotificationScope>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<NotificationScope>
     */
    public static function modelClass(): string
    {
        return NotificationScope::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(NotificationScope::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(NotificationScope::class);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationScope>): NotificationScope  $read
     * @return NotificationScopeResolver<NotificationScope>&RecordResolver<NotificationScope>
     */
    protected static function makeRecord(Closure $read): NotificationScopeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends NotificationScopeResolver<NotificationScope>
             *
             * @implements RecordResolver<NotificationScope>
             */
            class extends NotificationScopeResolver implements RecordResolver
            {
                final public function resolve(): NotificationScope
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationScope>): Option<NotificationScope>  $read
     * @return NotificationScopeResolver<Option<NotificationScope>>&OptionResolver<NotificationScope>
     */
    protected static function makeOption(Closure $read): NotificationScopeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends NotificationScopeResolver<Option<NotificationScope>>
             *
             * @implements OptionResolver<NotificationScope>
             */
            class extends NotificationScopeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationScope>): Collection<int, NotificationScope>  $read
     * @return NotificationScopeResolver<Collection<int, NotificationScope>>&CollectionResolver<NotificationScope>
     */
    protected static function makeCollection(Closure $read): NotificationScopeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends NotificationScopeResolver<Collection<int, NotificationScope>>
             *
             * @implements CollectionResolver<NotificationScope>
             */
            class extends NotificationScopeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationScope>): LengthAwarePaginator<int, NotificationScope>  $read
     * @return NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>>&PaginatorResolver<NotificationScope>
     */
    protected static function makePaginator(Closure $read): NotificationScopeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>>
             *
             * @implements PaginatorResolver<NotificationScope>
             */
            class extends NotificationScopeResolver implements PaginatorResolver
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
        $query = $this->readQuery(NotificationScope::query());

        return $this->readFrom($query);
    }
}
