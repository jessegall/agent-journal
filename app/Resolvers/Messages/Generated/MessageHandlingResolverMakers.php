<?php

declare(strict_types=1);

namespace App\Resolvers\Messages\Generated;

use App\Messages\Models\MessageHandling;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\MessageHandlingResolver;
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
 * The standard makers of MessageHandlingResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<MessageHandling>
 *
 * @phpstan-type MessageHandlingRecordResult MessageHandlingResolver<MessageHandling>&RecordResolver<MessageHandling>
 * @phpstan-type MessageHandlingOptionResult MessageHandlingResolver<Option<MessageHandling>>&OptionResolver<MessageHandling>
 * @phpstan-type MessageHandlingCollectionResult MessageHandlingResolver<Collection<int, MessageHandling>>&CollectionResolver<MessageHandling>
 * @phpstan-type MessageHandlingPaginatorResult MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>>&PaginatorResolver<MessageHandling>
 */
trait MessageHandlingResolverMakers
{
    /**
     * @use ResolvesRecords<MessageHandling, MessageHandlingRecordResult, MessageHandlingOptionResult, MessageHandlingCollectionResult, MessageHandlingPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>
     */
    protected static function scopeOneById(string $id): MessageHandlingResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>
     */
    protected static function scopeOptionalById(string $id): MessageHandlingResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>
     */
    protected static function scopeManyById(string ...$ids): MessageHandlingResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MessageHandlingResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<MessageHandling>): mixed) | RecordScope<MessageHandling>  $scope
     * @return MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>
     */
    public static function oneInScope(callable|RecordScope $scope): MessageHandlingResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageHandling>): mixed) | RecordScope<MessageHandling>  $scope
     * @return MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>
     */
    public static function optionalInScope(callable|RecordScope $scope): MessageHandlingResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageHandling>): mixed) | RecordScope<MessageHandling>  $scope
     * @return MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>
     */
    public static function manyInScope(callable|RecordScope $scope): MessageHandlingResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessageHandling>): mixed) | RecordScope<MessageHandling>  $scope
     * @return MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MessageHandlingResolver&PaginatorResolver {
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
     * A resolver of MessageHandling records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<MessageHandling>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<MessageHandling>
     */
    public static function modelClass(): string
    {
        return MessageHandling::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(MessageHandling::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(MessageHandling::class);
    }

    /**
     * @param  Closure(JournalBuilder<MessageHandling>): MessageHandling  $read
     * @return MessageHandlingResolver<MessageHandling>&RecordResolver<MessageHandling>
     */
    protected static function makeRecord(Closure $read): MessageHandlingResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends MessageHandlingResolver<MessageHandling>
             *
             * @implements RecordResolver<MessageHandling>
             */
            class extends MessageHandlingResolver implements RecordResolver
            {
                final public function resolve(): MessageHandling
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageHandling>): Option<MessageHandling>  $read
     * @return MessageHandlingResolver<Option<MessageHandling>>&OptionResolver<MessageHandling>
     */
    protected static function makeOption(Closure $read): MessageHandlingResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends MessageHandlingResolver<Option<MessageHandling>>
             *
             * @implements OptionResolver<MessageHandling>
             */
            class extends MessageHandlingResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageHandling>): Collection<int, MessageHandling>  $read
     * @return MessageHandlingResolver<Collection<int, MessageHandling>>&CollectionResolver<MessageHandling>
     */
    protected static function makeCollection(Closure $read): MessageHandlingResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends MessageHandlingResolver<Collection<int, MessageHandling>>
             *
             * @implements CollectionResolver<MessageHandling>
             */
            class extends MessageHandlingResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessageHandling>): LengthAwarePaginator<int, MessageHandling>  $read
     * @return MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>>&PaginatorResolver<MessageHandling>
     */
    protected static function makePaginator(Closure $read): MessageHandlingResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>>
             *
             * @implements PaginatorResolver<MessageHandling>
             */
            class extends MessageHandlingResolver implements PaginatorResolver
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
        $query = $this->readQuery(MessageHandling::query());

        return $this->readFrom($query);
    }
}
