<?php

declare(strict_types=1);

namespace App\Resolvers\Messages\Generated;

use App\Messages\Models\MessageReadEntry;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\MessageReadEntryResolver;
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
 * The standard makers of MessageReadEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<MessageReadEntry>
 *
 * @phpstan-type MessageReadEntryRecordResult MessageReadEntryResolver<MessageReadEntry>&RecordResolver<MessageReadEntry>
 * @phpstan-type MessageReadEntryOptionResult MessageReadEntryResolver<Option<MessageReadEntry>>&OptionResolver<MessageReadEntry>
 * @phpstan-type MessageReadEntryCollectionResult MessageReadEntryResolver<Collection<int, MessageReadEntry>>&CollectionResolver<MessageReadEntry>
 * @phpstan-type MessageReadEntryPaginatorResult MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>>&PaginatorResolver<MessageReadEntry>
 */
trait MessageReadEntryResolverMakers
{
    /**
     * @use ResolvesRecords<MessageReadEntry, MessageReadEntryRecordResult, MessageReadEntryOptionResult, MessageReadEntryCollectionResult, MessageReadEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>
     */
    protected static function scopeOneById(string $id): MessageReadEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>
     */
    protected static function scopeOptionalById(string $id): MessageReadEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>
     */
    protected static function scopeManyById(string ...$ids): MessageReadEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MessageReadEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<MessageReadEntry>): mixed) | RecordScope<MessageReadEntry>  $scope
     * @return MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): MessageReadEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageReadEntry>): mixed) | RecordScope<MessageReadEntry>  $scope
     * @return MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): MessageReadEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageReadEntry>): mixed) | RecordScope<MessageReadEntry>  $scope
     * @return MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): MessageReadEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageReadEntry>): mixed) | RecordScope<MessageReadEntry>  $scope
     * @return MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MessageReadEntryResolver&PaginatorResolver {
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
     * A resolver of MessageReadEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<MessageReadEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<MessageReadEntry>
     */
    public static function modelClass(): string
    {
        return MessageReadEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(MessageReadEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(MessageReadEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<MessageReadEntry>): MessageReadEntry  $read
     * @return MessageReadEntryResolver<MessageReadEntry>&RecordResolver<MessageReadEntry>
     */
    protected static function makeRecord(Closure $read): MessageReadEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends MessageReadEntryResolver<MessageReadEntry>
             *
             * @implements RecordResolver<MessageReadEntry>
             */
            class extends MessageReadEntryResolver implements RecordResolver
            {
                final public function resolve(): MessageReadEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageReadEntry>): Option<MessageReadEntry>  $read
     * @return MessageReadEntryResolver<Option<MessageReadEntry>>&OptionResolver<MessageReadEntry>
     */
    protected static function makeOption(Closure $read): MessageReadEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends MessageReadEntryResolver<Option<MessageReadEntry>>
             *
             * @implements OptionResolver<MessageReadEntry>
             */
            class extends MessageReadEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageReadEntry>): Collection<int, MessageReadEntry>  $read
     * @return MessageReadEntryResolver<Collection<int, MessageReadEntry>>&CollectionResolver<MessageReadEntry>
     */
    protected static function makeCollection(Closure $read): MessageReadEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends MessageReadEntryResolver<Collection<int, MessageReadEntry>>
             *
             * @implements CollectionResolver<MessageReadEntry>
             */
            class extends MessageReadEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageReadEntry>): LengthAwarePaginator<int, MessageReadEntry>  $read
     * @return MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>>&PaginatorResolver<MessageReadEntry>
     */
    protected static function makePaginator(Closure $read): MessageReadEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>>
             *
             * @implements PaginatorResolver<MessageReadEntry>
             */
            class extends MessageReadEntryResolver implements PaginatorResolver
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
        $query = $this->readQuery(MessageReadEntry::query());

        return $this->readFrom($query);
    }
}
