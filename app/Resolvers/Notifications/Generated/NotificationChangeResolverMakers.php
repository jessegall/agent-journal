<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Generated;

use App\Notifications\Models\NotificationChange;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Notifications\NotificationChangeResolver;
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
 * The standard makers of NotificationChangeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<NotificationChange>
 *
 * @phpstan-type NotificationChangeRecordResult NotificationChangeResolver<NotificationChange>&RecordResolver<NotificationChange>
 * @phpstan-type NotificationChangeOptionResult NotificationChangeResolver<Option<NotificationChange>>&OptionResolver<NotificationChange>
 * @phpstan-type NotificationChangeCollectionResult NotificationChangeResolver<Collection<int, NotificationChange>>&CollectionResolver<NotificationChange>
 * @phpstan-type NotificationChangePaginatorResult NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>>&PaginatorResolver<NotificationChange>
 */
trait NotificationChangeResolverMakers
{
    /**
     * @use ResolvesRecords<NotificationChange, NotificationChangeRecordResult, NotificationChangeOptionResult, NotificationChangeCollectionResult, NotificationChangePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>
     */
    protected static function scopeOneById(string $id): NotificationChangeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>
     */
    protected static function scopeOptionalById(string $id): NotificationChangeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>
     */
    protected static function scopeManyById(string ...$ids): NotificationChangeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): NotificationChangeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationChange>): mixed) | RecordScope<NotificationChange>  $scope
     * @return NotificationChangeResolver<NotificationChange> & RecordResolver<NotificationChange>
     */
    public static function oneInScope(callable|RecordScope $scope): NotificationChangeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationChange>): mixed) | RecordScope<NotificationChange>  $scope
     * @return NotificationChangeResolver<Option<NotificationChange>> & OptionResolver<NotificationChange>
     */
    public static function optionalInScope(callable|RecordScope $scope): NotificationChangeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationChange>): mixed) | RecordScope<NotificationChange>  $scope
     * @return NotificationChangeResolver<Collection<int, NotificationChange>> & CollectionResolver<NotificationChange>
     */
    public static function manyInScope(callable|RecordScope $scope): NotificationChangeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<NotificationChange>): mixed) | RecordScope<NotificationChange>  $scope
     * @return NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>> & PaginatorResolver<NotificationChange>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): NotificationChangeResolver&PaginatorResolver {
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
     * A resolver of NotificationChange records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<NotificationChange>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<NotificationChange>
     */
    public static function modelClass(): string
    {
        return NotificationChange::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(NotificationChange::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(NotificationChange::class);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationChange>): NotificationChange  $read
     * @return NotificationChangeResolver<NotificationChange>&RecordResolver<NotificationChange>
     */
    protected static function makeRecord(Closure $read): NotificationChangeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends NotificationChangeResolver<NotificationChange>
             *
             * @implements RecordResolver<NotificationChange>
             */
            class extends NotificationChangeResolver implements RecordResolver
            {
                final public function resolve(): NotificationChange
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationChange>): Option<NotificationChange>  $read
     * @return NotificationChangeResolver<Option<NotificationChange>>&OptionResolver<NotificationChange>
     */
    protected static function makeOption(Closure $read): NotificationChangeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends NotificationChangeResolver<Option<NotificationChange>>
             *
             * @implements OptionResolver<NotificationChange>
             */
            class extends NotificationChangeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationChange>): Collection<int, NotificationChange>  $read
     * @return NotificationChangeResolver<Collection<int, NotificationChange>>&CollectionResolver<NotificationChange>
     */
    protected static function makeCollection(Closure $read): NotificationChangeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends NotificationChangeResolver<Collection<int, NotificationChange>>
             *
             * @implements CollectionResolver<NotificationChange>
             */
            class extends NotificationChangeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<NotificationChange>): LengthAwarePaginator<int, NotificationChange>  $read
     * @return NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>>&PaginatorResolver<NotificationChange>
     */
    protected static function makePaginator(Closure $read): NotificationChangeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends NotificationChangeResolver<LengthAwarePaginator<int, NotificationChange>>
             *
             * @implements PaginatorResolver<NotificationChange>
             */
            class extends NotificationChangeResolver implements PaginatorResolver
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
        $query = $this->readQuery(NotificationChange::query());

        return $this->readFrom($query);
    }
}
