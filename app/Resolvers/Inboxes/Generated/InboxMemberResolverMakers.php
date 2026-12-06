<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Generated;

use App\Inboxes\Models\InboxMember;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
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
 * The standard makers of InboxMemberResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<InboxMember>
 *
 * @phpstan-type InboxMemberRecordResult InboxMemberResolver<InboxMember>&RecordResolver<InboxMember>
 * @phpstan-type InboxMemberOptionResult InboxMemberResolver<Option<InboxMember>>&OptionResolver<InboxMember>
 * @phpstan-type InboxMemberCollectionResult InboxMemberResolver<Collection<int, InboxMember>>&CollectionResolver<InboxMember>
 * @phpstan-type InboxMemberPaginatorResult InboxMemberResolver<LengthAwarePaginator<int, InboxMember>>&PaginatorResolver<InboxMember>
 */
trait InboxMemberResolverMakers
{
    /**
     * @use ResolvesRecords<InboxMember, InboxMemberRecordResult, InboxMemberOptionResult, InboxMemberCollectionResult, InboxMemberPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>
     */
    protected static function scopeOneById(string $id): InboxMemberResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>
     */
    protected static function scopeOptionalById(string $id): InboxMemberResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>
     */
    protected static function scopeManyById(string ...$ids): InboxMemberResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): InboxMemberResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMember>): mixed) | RecordScope<InboxMember>  $scope
     * @return InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>
     */
    public static function oneInScope(callable|RecordScope $scope): InboxMemberResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMember>): mixed) | RecordScope<InboxMember>  $scope
     * @return InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>
     */
    public static function optionalInScope(callable|RecordScope $scope): InboxMemberResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMember>): mixed) | RecordScope<InboxMember>  $scope
     * @return InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>
     */
    public static function manyInScope(callable|RecordScope $scope): InboxMemberResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMember>): mixed) | RecordScope<InboxMember>  $scope
     * @return InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): InboxMemberResolver&PaginatorResolver {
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
     * A resolver of InboxMember records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<InboxMember>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<InboxMember>
     */
    public static function modelClass(): string
    {
        return InboxMember::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(InboxMember::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(InboxMember::class);
    }

    /**
     * @param  Closure(JournalBuilder<InboxMember>): InboxMember  $read
     * @return InboxMemberResolver<InboxMember>&RecordResolver<InboxMember>
     */
    protected static function makeRecord(Closure $read): InboxMemberResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends InboxMemberResolver<InboxMember>
             *
             * @implements RecordResolver<InboxMember>
             */
            class extends InboxMemberResolver implements RecordResolver
            {
                final public function resolve(): InboxMember
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<InboxMember>): Option<InboxMember>  $read
     * @return InboxMemberResolver<Option<InboxMember>>&OptionResolver<InboxMember>
     */
    protected static function makeOption(Closure $read): InboxMemberResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends InboxMemberResolver<Option<InboxMember>>
             *
             * @implements OptionResolver<InboxMember>
             */
            class extends InboxMemberResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<InboxMember>): Collection<int, InboxMember>  $read
     * @return InboxMemberResolver<Collection<int, InboxMember>>&CollectionResolver<InboxMember>
     */
    protected static function makeCollection(Closure $read): InboxMemberResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends InboxMemberResolver<Collection<int, InboxMember>>
             *
             * @implements CollectionResolver<InboxMember>
             */
            class extends InboxMemberResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<InboxMember>): LengthAwarePaginator<int, InboxMember>  $read
     * @return InboxMemberResolver<LengthAwarePaginator<int, InboxMember>>&PaginatorResolver<InboxMember>
     */
    protected static function makePaginator(Closure $read): InboxMemberResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends InboxMemberResolver<LengthAwarePaginator<int, InboxMember>>
             *
             * @implements PaginatorResolver<InboxMember>
             */
            class extends InboxMemberResolver implements PaginatorResolver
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
        $query = $this->readQuery(InboxMember::query());

        return $this->readFrom($query);
    }
}
