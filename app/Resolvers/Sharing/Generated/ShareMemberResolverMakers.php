<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareMemberResolver;
use App\Sharing\Models\ShareMember;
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
 * The standard makers of ShareMemberResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareMember>
 *
 * @phpstan-type ShareMemberRecordResult ShareMemberResolver<ShareMember>&RecordResolver<ShareMember>
 * @phpstan-type ShareMemberOptionResult ShareMemberResolver<Option<ShareMember>>&OptionResolver<ShareMember>
 * @phpstan-type ShareMemberCollectionResult ShareMemberResolver<Collection<int, ShareMember>>&CollectionResolver<ShareMember>
 * @phpstan-type ShareMemberPaginatorResult ShareMemberResolver<LengthAwarePaginator<int, ShareMember>>&PaginatorResolver<ShareMember>
 */
trait ShareMemberResolverMakers
{
    /**
     * @use ResolvesRecords<ShareMember, ShareMemberRecordResult, ShareMemberOptionResult, ShareMemberCollectionResult, ShareMemberPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>
     */
    protected static function scopeOneById(string $id): ShareMemberResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>
     */
    protected static function scopeOptionalById(string $id): ShareMemberResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>
     */
    protected static function scopeManyById(string ...$ids): ShareMemberResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareMemberResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShareMember>): mixed) | RecordScope<ShareMember>  $scope
     * @return ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareMemberResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareMember>): mixed) | RecordScope<ShareMember>  $scope
     * @return ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareMemberResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareMember>): mixed) | RecordScope<ShareMember>  $scope
     * @return ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareMemberResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareMember>): mixed) | RecordScope<ShareMember>  $scope
     * @return ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareMemberResolver&PaginatorResolver {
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
     * A resolver of ShareMember records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShareMember>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShareMember>
     */
    public static function modelClass(): string
    {
        return ShareMember::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareMember::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareMember::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareMember>): ShareMember  $read
     * @return ShareMemberResolver<ShareMember>&RecordResolver<ShareMember>
     */
    protected static function makeRecord(Closure $read): ShareMemberResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareMemberResolver<ShareMember>
             *
             * @implements RecordResolver<ShareMember>
             */
            class extends ShareMemberResolver implements RecordResolver
            {
                final public function resolve(): ShareMember
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareMember>): Option<ShareMember>  $read
     * @return ShareMemberResolver<Option<ShareMember>>&OptionResolver<ShareMember>
     */
    protected static function makeOption(Closure $read): ShareMemberResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareMemberResolver<Option<ShareMember>>
             *
             * @implements OptionResolver<ShareMember>
             */
            class extends ShareMemberResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareMember>): Collection<int, ShareMember>  $read
     * @return ShareMemberResolver<Collection<int, ShareMember>>&CollectionResolver<ShareMember>
     */
    protected static function makeCollection(Closure $read): ShareMemberResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareMemberResolver<Collection<int, ShareMember>>
             *
             * @implements CollectionResolver<ShareMember>
             */
            class extends ShareMemberResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareMember>): LengthAwarePaginator<int, ShareMember>  $read
     * @return ShareMemberResolver<LengthAwarePaginator<int, ShareMember>>&PaginatorResolver<ShareMember>
     */
    protected static function makePaginator(Closure $read): ShareMemberResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareMemberResolver<LengthAwarePaginator<int, ShareMember>>
             *
             * @implements PaginatorResolver<ShareMember>
             */
            class extends ShareMemberResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShareMember::query());

        return $this->readFrom($query);
    }
}
