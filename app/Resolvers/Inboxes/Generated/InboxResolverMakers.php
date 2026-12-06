<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Generated;

use App\Inboxes\Models\Inbox;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Inboxes\InboxResolver;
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
 * The standard makers of InboxResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Inbox>
 *
 * @phpstan-type InboxRecordResult InboxResolver<Inbox>&RecordResolver<Inbox>
 * @phpstan-type InboxOptionResult InboxResolver<Option<Inbox>>&OptionResolver<Inbox>
 * @phpstan-type InboxCollectionResult InboxResolver<Collection<int, Inbox>>&CollectionResolver<Inbox>
 * @phpstan-type InboxPaginatorResult InboxResolver<LengthAwarePaginator<int, Inbox>>&PaginatorResolver<Inbox>
 */
trait InboxResolverMakers
{
    /**
     * @use ResolvesRecords<Inbox, InboxRecordResult, InboxOptionResult, InboxCollectionResult, InboxPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return InboxResolver<Inbox> & RecordResolver<Inbox>
     */
    protected static function scopeOneById(string $id): InboxResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return InboxResolver<Option<Inbox>> & OptionResolver<Inbox>
     */
    protected static function scopeOptionalById(string $id): InboxResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>
     */
    protected static function scopeManyById(string ...$ids): InboxResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): InboxResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Inbox>): mixed) | RecordScope<Inbox>  $scope
     * @return InboxResolver<Inbox> & RecordResolver<Inbox>
     */
    public static function oneInScope(callable|RecordScope $scope): InboxResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Inbox>): mixed) | RecordScope<Inbox>  $scope
     * @return InboxResolver<Option<Inbox>> & OptionResolver<Inbox>
     */
    public static function optionalInScope(callable|RecordScope $scope): InboxResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Inbox>): mixed) | RecordScope<Inbox>  $scope
     * @return InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>
     */
    public static function manyInScope(callable|RecordScope $scope): InboxResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Inbox>): mixed) | RecordScope<Inbox>  $scope
     * @return InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): InboxResolver&PaginatorResolver {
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
     * A resolver of Inbox records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Inbox>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Inbox>
     */
    public static function modelClass(): string
    {
        return Inbox::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Inbox::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Inbox::class);
    }

    /**
     * @param  Closure(JournalBuilder<Inbox>): Inbox  $read
     * @return InboxResolver<Inbox>&RecordResolver<Inbox>
     */
    protected static function makeRecord(Closure $read): InboxResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends InboxResolver<Inbox>
             *
             * @implements RecordResolver<Inbox>
             */
            class extends InboxResolver implements RecordResolver
            {
                final public function resolve(): Inbox
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Inbox>): Option<Inbox>  $read
     * @return InboxResolver<Option<Inbox>>&OptionResolver<Inbox>
     */
    protected static function makeOption(Closure $read): InboxResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends InboxResolver<Option<Inbox>>
             *
             * @implements OptionResolver<Inbox>
             */
            class extends InboxResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Inbox>): Collection<int, Inbox>  $read
     * @return InboxResolver<Collection<int, Inbox>>&CollectionResolver<Inbox>
     */
    protected static function makeCollection(Closure $read): InboxResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends InboxResolver<Collection<int, Inbox>>
             *
             * @implements CollectionResolver<Inbox>
             */
            class extends InboxResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Inbox>): LengthAwarePaginator<int, Inbox>  $read
     * @return InboxResolver<LengthAwarePaginator<int, Inbox>>&PaginatorResolver<Inbox>
     */
    protected static function makePaginator(Closure $read): InboxResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends InboxResolver<LengthAwarePaginator<int, Inbox>>
             *
             * @implements PaginatorResolver<Inbox>
             */
            class extends InboxResolver implements PaginatorResolver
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
        $query = $this->readQuery(Inbox::query());

        return $this->readFrom($query);
    }
}
