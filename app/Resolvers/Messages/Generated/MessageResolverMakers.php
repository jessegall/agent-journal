<?php

declare(strict_types=1);

namespace App\Resolvers\Messages\Generated;

use App\Messages\Models\Message;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\MessageResolver;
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
 * The standard makers of MessageResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Message>
 *
 * @phpstan-type MessageRecordResult MessageResolver<Message>&RecordResolver<Message>
 * @phpstan-type MessageOptionResult MessageResolver<Option<Message>>&OptionResolver<Message>
 * @phpstan-type MessageCollectionResult MessageResolver<Collection<int, Message>>&CollectionResolver<Message>
 * @phpstan-type MessagePaginatorResult MessageResolver<LengthAwarePaginator<int, Message>>&PaginatorResolver<Message>
 */
trait MessageResolverMakers
{
    /**
     * @use ResolvesRecords<Message, MessageRecordResult, MessageOptionResult, MessageCollectionResult, MessagePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return MessageResolver<Message> & RecordResolver<Message>
     */
    protected static function scopeOneById(string $id): MessageResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return MessageResolver<Option<Message>> & OptionResolver<Message>
     */
    protected static function scopeOptionalById(string $id): MessageResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return MessageResolver<Collection<int, Message>> & CollectionResolver<Message>
     */
    protected static function scopeManyById(string ...$ids): MessageResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MessageResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Message>): mixed) | RecordScope<Message>  $scope
     * @return MessageResolver<Message> & RecordResolver<Message>
     */
    public static function oneInScope(callable|RecordScope $scope): MessageResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Message>): mixed) | RecordScope<Message>  $scope
     * @return MessageResolver<Option<Message>> & OptionResolver<Message>
     */
    public static function optionalInScope(callable|RecordScope $scope): MessageResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Message>): mixed) | RecordScope<Message>  $scope
     * @return MessageResolver<Collection<int, Message>> & CollectionResolver<Message>
     */
    public static function manyInScope(callable|RecordScope $scope): MessageResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Message>): mixed) | RecordScope<Message>  $scope
     * @return MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MessageResolver&PaginatorResolver {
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
     * A resolver of Message records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Message>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Message>
     */
    public static function modelClass(): string
    {
        return Message::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Message::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Message::class);
    }

    /**
     * @param  Closure(JournalBuilder<Message>): Message  $read
     * @return MessageResolver<Message>&RecordResolver<Message>
     */
    protected static function makeRecord(Closure $read): MessageResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends MessageResolver<Message>
             *
             * @implements RecordResolver<Message>
             */
            class extends MessageResolver implements RecordResolver
            {
                final public function resolve(): Message
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Message>): Option<Message>  $read
     * @return MessageResolver<Option<Message>>&OptionResolver<Message>
     */
    protected static function makeOption(Closure $read): MessageResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends MessageResolver<Option<Message>>
             *
             * @implements OptionResolver<Message>
             */
            class extends MessageResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Message>): Collection<int, Message>  $read
     * @return MessageResolver<Collection<int, Message>>&CollectionResolver<Message>
     */
    protected static function makeCollection(Closure $read): MessageResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends MessageResolver<Collection<int, Message>>
             *
             * @implements CollectionResolver<Message>
             */
            class extends MessageResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Message>): LengthAwarePaginator<int, Message>  $read
     * @return MessageResolver<LengthAwarePaginator<int, Message>>&PaginatorResolver<Message>
     */
    protected static function makePaginator(Closure $read): MessageResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends MessageResolver<LengthAwarePaginator<int, Message>>
             *
             * @implements PaginatorResolver<Message>
             */
            class extends MessageResolver implements PaginatorResolver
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
        $query = $this->readQuery(Message::query());

        return $this->readFrom($query);
    }
}
