<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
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
 * The standard makers of ShareResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Share>
 *
 * @phpstan-type ShareRecordResult ShareResolver<Share>&RecordResolver<Share>
 * @phpstan-type ShareOptionResult ShareResolver<Option<Share>>&OptionResolver<Share>
 * @phpstan-type ShareCollectionResult ShareResolver<Collection<int, Share>>&CollectionResolver<Share>
 * @phpstan-type SharePaginatorResult ShareResolver<LengthAwarePaginator<int, Share>>&PaginatorResolver<Share>
 */
trait ShareResolverMakers
{
    /**
     * @use ResolvesRecords<Share, ShareRecordResult, ShareOptionResult, ShareCollectionResult, SharePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareResolver<Share> & RecordResolver<Share>
     */
    protected static function scopeOneById(string $id): ShareResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareResolver<Option<Share>> & OptionResolver<Share>
     */
    protected static function scopeOptionalById(string $id): ShareResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareResolver<Collection<int, Share>> & CollectionResolver<Share>
     */
    protected static function scopeManyById(string ...$ids): ShareResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Share>): mixed) | RecordScope<Share>  $scope
     * @return ShareResolver<Share> & RecordResolver<Share>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Share>): mixed) | RecordScope<Share>  $scope
     * @return ShareResolver<Option<Share>> & OptionResolver<Share>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Share>): mixed) | RecordScope<Share>  $scope
     * @return ShareResolver<Collection<int, Share>> & CollectionResolver<Share>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Share>): mixed) | RecordScope<Share>  $scope
     * @return ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareResolver&PaginatorResolver {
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
     * A resolver of Share records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Share>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Share>
     */
    public static function modelClass(): string
    {
        return Share::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Share::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Share::class);
    }

    /**
     * @param  Closure(JournalBuilder<Share>): Share  $read
     * @return ShareResolver<Share>&RecordResolver<Share>
     */
    protected static function makeRecord(Closure $read): ShareResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareResolver<Share>
             *
             * @implements RecordResolver<Share>
             */
            class extends ShareResolver implements RecordResolver
            {
                final public function resolve(): Share
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Share>): Option<Share>  $read
     * @return ShareResolver<Option<Share>>&OptionResolver<Share>
     */
    protected static function makeOption(Closure $read): ShareResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareResolver<Option<Share>>
             *
             * @implements OptionResolver<Share>
             */
            class extends ShareResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Share>): Collection<int, Share>  $read
     * @return ShareResolver<Collection<int, Share>>&CollectionResolver<Share>
     */
    protected static function makeCollection(Closure $read): ShareResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareResolver<Collection<int, Share>>
             *
             * @implements CollectionResolver<Share>
             */
            class extends ShareResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Share>): LengthAwarePaginator<int, Share>  $read
     * @return ShareResolver<LengthAwarePaginator<int, Share>>&PaginatorResolver<Share>
     */
    protected static function makePaginator(Closure $read): ShareResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareResolver<LengthAwarePaginator<int, Share>>
             *
             * @implements PaginatorResolver<Share>
             */
            class extends ShareResolver implements PaginatorResolver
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
        $query = $this->readQuery(Share::query());

        return $this->readFrom($query);
    }
}
