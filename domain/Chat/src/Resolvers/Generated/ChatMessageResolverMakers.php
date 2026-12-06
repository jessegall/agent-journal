<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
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
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ChatMessageResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ChatMessage>
 *
 * @phpstan-type ChatMessageRecordResult ChatMessageResolver<ChatMessage>&RecordResolver<ChatMessage>
 * @phpstan-type ChatMessageOptionResult ChatMessageResolver<Option<ChatMessage>>&OptionResolver<ChatMessage>
 * @phpstan-type ChatMessageCollectionResult ChatMessageResolver<Collection<int, ChatMessage>>&CollectionResolver<ChatMessage>
 * @phpstan-type ChatMessagePaginatorResult ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>>&PaginatorResolver<ChatMessage>
 */
trait ChatMessageResolverMakers
{
    /**
     * @use ResolvesRecords<ChatMessage, ChatMessageRecordResult, ChatMessageOptionResult, ChatMessageCollectionResult, ChatMessagePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>
     */
    protected static function scopeOneById(string $id): ChatMessageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>
     */
    protected static function scopeOptionalById(string $id): ChatMessageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>
     */
    protected static function scopeManyById(string ...$ids): ChatMessageResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ChatMessageResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ChatMessage>): mixed) | RecordScope<ChatMessage>  $scope
     * @return ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>
     */
    public static function oneInScope(callable|RecordScope $scope): ChatMessageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ChatMessage>): mixed) | RecordScope<ChatMessage>  $scope
     * @return ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>
     */
    public static function optionalInScope(callable|RecordScope $scope): ChatMessageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ChatMessage>): mixed) | RecordScope<ChatMessage>  $scope
     * @return ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>
     */
    public static function manyInScope(callable|RecordScope $scope): ChatMessageResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ChatMessage>): mixed) | RecordScope<ChatMessage>  $scope
     * @return ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ChatMessageResolver&PaginatorResolver {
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
     * A resolver of ChatMessage records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ChatMessage>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ChatMessage>
     */
    public static function modelClass(): string
    {
        return ChatMessage::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ChatMessage::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ChatMessage::class);
    }

    /**
     * @param  Closure(JournalBuilder<ChatMessage>): ChatMessage  $read
     * @return ChatMessageResolver<ChatMessage>&RecordResolver<ChatMessage>
     */
    protected static function makeRecord(Closure $read): ChatMessageResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ChatMessageResolver<ChatMessage>
             *
             * @implements RecordResolver<ChatMessage>
             */
            class extends ChatMessageResolver implements RecordResolver
            {
                final public function resolve(): ChatMessage
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ChatMessage>): Option<ChatMessage>  $read
     * @return ChatMessageResolver<Option<ChatMessage>>&OptionResolver<ChatMessage>
     */
    protected static function makeOption(Closure $read): ChatMessageResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ChatMessageResolver<Option<ChatMessage>>
             *
             * @implements OptionResolver<ChatMessage>
             */
            class extends ChatMessageResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ChatMessage>): Collection<int, ChatMessage>  $read
     * @return ChatMessageResolver<Collection<int, ChatMessage>>&CollectionResolver<ChatMessage>
     */
    protected static function makeCollection(Closure $read): ChatMessageResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ChatMessageResolver<Collection<int, ChatMessage>>
             *
             * @implements CollectionResolver<ChatMessage>
             */
            class extends ChatMessageResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ChatMessage>): LengthAwarePaginator<int, ChatMessage>  $read
     * @return ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>>&PaginatorResolver<ChatMessage>
     */
    protected static function makePaginator(Closure $read): ChatMessageResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>>
             *
             * @implements PaginatorResolver<ChatMessage>
             */
            class extends ChatMessageResolver implements PaginatorResolver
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
        $query = $this->readQuery(ChatMessage::query());

        return $this->readFrom($query);
    }
}
