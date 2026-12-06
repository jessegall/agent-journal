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
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Resolvers\MessagePinResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of MessagePinResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<MessagePin>
 *
 * @phpstan-type MessagePinRecordResult MessagePinResolver<MessagePin>&RecordResolver<MessagePin>
 * @phpstan-type MessagePinOptionResult MessagePinResolver<Option<MessagePin>>&OptionResolver<MessagePin>
 * @phpstan-type MessagePinCollectionResult MessagePinResolver<Collection<int, MessagePin>>&CollectionResolver<MessagePin>
 * @phpstan-type MessagePinPaginatorResult MessagePinResolver<LengthAwarePaginator<int, MessagePin>>&PaginatorResolver<MessagePin>
 */
trait MessagePinResolverMakers
{
    /**
     * @use ResolvesRecords<MessagePin, MessagePinRecordResult, MessagePinOptionResult, MessagePinCollectionResult, MessagePinPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return MessagePinResolver<MessagePin> & RecordResolver<MessagePin>
     */
    protected static function scopeOneById(string $id): MessagePinResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>
     */
    protected static function scopeOptionalById(string $id): MessagePinResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>
     */
    protected static function scopeManyById(string ...$ids): MessagePinResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MessagePinResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<MessagePin>): mixed) | RecordScope<MessagePin>  $scope
     * @return MessagePinResolver<MessagePin> & RecordResolver<MessagePin>
     */
    public static function oneInScope(callable|RecordScope $scope): MessagePinResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessagePin>): mixed) | RecordScope<MessagePin>  $scope
     * @return MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>
     */
    public static function optionalInScope(callable|RecordScope $scope): MessagePinResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessagePin>): mixed) | RecordScope<MessagePin>  $scope
     * @return MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>
     */
    public static function manyInScope(callable|RecordScope $scope): MessagePinResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<MessagePin>): mixed) | RecordScope<MessagePin>  $scope
     * @return MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MessagePinResolver&PaginatorResolver {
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
     * A resolver of MessagePin records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<MessagePin>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<MessagePin>
     */
    public static function modelClass(): string
    {
        return MessagePin::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(MessagePin::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(MessagePin::class);
    }

    /**
     * @param  Closure(JournalBuilder<MessagePin>): MessagePin  $read
     * @return MessagePinResolver<MessagePin>&RecordResolver<MessagePin>
     */
    protected static function makeRecord(Closure $read): MessagePinResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends MessagePinResolver<MessagePin>
             *
             * @implements RecordResolver<MessagePin>
             */
            class extends MessagePinResolver implements RecordResolver
            {
                final public function resolve(): MessagePin
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessagePin>): Option<MessagePin>  $read
     * @return MessagePinResolver<Option<MessagePin>>&OptionResolver<MessagePin>
     */
    protected static function makeOption(Closure $read): MessagePinResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends MessagePinResolver<Option<MessagePin>>
             *
             * @implements OptionResolver<MessagePin>
             */
            class extends MessagePinResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessagePin>): Collection<int, MessagePin>  $read
     * @return MessagePinResolver<Collection<int, MessagePin>>&CollectionResolver<MessagePin>
     */
    protected static function makeCollection(Closure $read): MessagePinResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends MessagePinResolver<Collection<int, MessagePin>>
             *
             * @implements CollectionResolver<MessagePin>
             */
            class extends MessagePinResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<MessagePin>): LengthAwarePaginator<int, MessagePin>  $read
     * @return MessagePinResolver<LengthAwarePaginator<int, MessagePin>>&PaginatorResolver<MessagePin>
     */
    protected static function makePaginator(Closure $read): MessagePinResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends MessagePinResolver<LengthAwarePaginator<int, MessagePin>>
             *
             * @implements PaginatorResolver<MessagePin>
             */
            class extends MessagePinResolver implements PaginatorResolver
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
        $query = $this->readQuery(MessagePin::query());

        return $this->readFrom($query);
    }
}
