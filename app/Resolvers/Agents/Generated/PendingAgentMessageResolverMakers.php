<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\PendingAgentMessage;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\PendingAgentMessageResolver;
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
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PendingAgentMessageResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PendingAgentMessage>
 *
 * @phpstan-type PendingAgentMessageRecordResult PendingAgentMessageResolver<PendingAgentMessage>&RecordResolver<PendingAgentMessage>
 * @phpstan-type PendingAgentMessageOptionResult PendingAgentMessageResolver<Option<PendingAgentMessage>>&OptionResolver<PendingAgentMessage>
 * @phpstan-type PendingAgentMessageCollectionResult PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>&CollectionResolver<PendingAgentMessage>
 * @phpstan-type PendingAgentMessagePaginatorResult PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>>&PaginatorResolver<PendingAgentMessage>
 */
trait PendingAgentMessageResolverMakers
{
    /**
     * @use ResolvesRecords<PendingAgentMessage, PendingAgentMessageRecordResult, PendingAgentMessageOptionResult, PendingAgentMessageCollectionResult, PendingAgentMessagePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PendingAgentMessageResolver<PendingAgentMessage> & RecordResolver<PendingAgentMessage>
     */
    protected static function scopeOneById(string $id): PendingAgentMessageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>> & OptionResolver<PendingAgentMessage>
     */
    protected static function scopeOptionalById(string $id): PendingAgentMessageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>> & CollectionResolver<PendingAgentMessage>
     */
    protected static function scopeManyById(string ...$ids): PendingAgentMessageResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>> & PaginatorResolver<PendingAgentMessage>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PendingAgentMessageResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<PendingAgentMessage>): mixed) | RecordScope<PendingAgentMessage>  $scope
     * @return PendingAgentMessageResolver<PendingAgentMessage> & RecordResolver<PendingAgentMessage>
     */
    public static function oneInScope(callable|RecordScope $scope): PendingAgentMessageResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingAgentMessage>): mixed) | RecordScope<PendingAgentMessage>  $scope
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>> & OptionResolver<PendingAgentMessage>
     */
    public static function optionalInScope(callable|RecordScope $scope): PendingAgentMessageResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingAgentMessage>): mixed) | RecordScope<PendingAgentMessage>  $scope
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>> & CollectionResolver<PendingAgentMessage>
     */
    public static function manyInScope(callable|RecordScope $scope): PendingAgentMessageResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingAgentMessage>): mixed) | RecordScope<PendingAgentMessage>  $scope
     * @return PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>> & PaginatorResolver<PendingAgentMessage>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PendingAgentMessageResolver&PaginatorResolver {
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
     * A resolver of PendingAgentMessage records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<PendingAgentMessage>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<PendingAgentMessage>
     */
    public static function modelClass(): string
    {
        return PendingAgentMessage::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PendingAgentMessage::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PendingAgentMessage::class);
    }

    /**
     * @param  Closure(JournalBuilder<PendingAgentMessage>): PendingAgentMessage  $read
     * @return PendingAgentMessageResolver<PendingAgentMessage>&RecordResolver<PendingAgentMessage>
     */
    protected static function makeRecord(Closure $read): PendingAgentMessageResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PendingAgentMessageResolver<PendingAgentMessage>
             *
             * @implements RecordResolver<PendingAgentMessage>
             */
            class extends PendingAgentMessageResolver implements RecordResolver
            {
                final public function resolve(): PendingAgentMessage
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingAgentMessage>): Option<PendingAgentMessage>  $read
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>>&OptionResolver<PendingAgentMessage>
     */
    protected static function makeOption(Closure $read): PendingAgentMessageResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PendingAgentMessageResolver<Option<PendingAgentMessage>>
             *
             * @implements OptionResolver<PendingAgentMessage>
             */
            class extends PendingAgentMessageResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingAgentMessage>): Collection<int, PendingAgentMessage>  $read
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>&CollectionResolver<PendingAgentMessage>
     */
    protected static function makeCollection(Closure $read): PendingAgentMessageResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>
             *
             * @implements CollectionResolver<PendingAgentMessage>
             */
            class extends PendingAgentMessageResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingAgentMessage>): LengthAwarePaginator<int, PendingAgentMessage>  $read
     * @return PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>>&PaginatorResolver<PendingAgentMessage>
     */
    protected static function makePaginator(Closure $read): PendingAgentMessageResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>>
             *
             * @implements PaginatorResolver<PendingAgentMessage>
             */
            class extends PendingAgentMessageResolver implements PaginatorResolver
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
        $query = $this->readQuery(PendingAgentMessage::query());

        return $this->readFrom($query);
    }
}
