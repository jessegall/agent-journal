<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\SharePreviewResolver;
use App\Sharing\Models\SharePreview;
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
 * The standard makers of SharePreviewResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SharePreview>
 *
 * @phpstan-type SharePreviewRecordResult SharePreviewResolver<SharePreview>&RecordResolver<SharePreview>
 * @phpstan-type SharePreviewOptionResult SharePreviewResolver<Option<SharePreview>>&OptionResolver<SharePreview>
 * @phpstan-type SharePreviewCollectionResult SharePreviewResolver<Collection<int, SharePreview>>&CollectionResolver<SharePreview>
 * @phpstan-type SharePreviewPaginatorResult SharePreviewResolver<LengthAwarePaginator<int, SharePreview>>&PaginatorResolver<SharePreview>
 */
trait SharePreviewResolverMakers
{
    /**
     * @use ResolvesRecords<SharePreview, SharePreviewRecordResult, SharePreviewOptionResult, SharePreviewCollectionResult, SharePreviewPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>
     */
    protected static function scopeOneById(string $id): SharePreviewResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>
     */
    protected static function scopeOptionalById(string $id): SharePreviewResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>
     */
    protected static function scopeManyById(string ...$ids): SharePreviewResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SharePreviewResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SharePreview>): mixed) | RecordScope<SharePreview>  $scope
     * @return SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>
     */
    public static function oneInScope(callable|RecordScope $scope): SharePreviewResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SharePreview>): mixed) | RecordScope<SharePreview>  $scope
     * @return SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>
     */
    public static function optionalInScope(callable|RecordScope $scope): SharePreviewResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SharePreview>): mixed) | RecordScope<SharePreview>  $scope
     * @return SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>
     */
    public static function manyInScope(callable|RecordScope $scope): SharePreviewResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SharePreview>): mixed) | RecordScope<SharePreview>  $scope
     * @return SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SharePreviewResolver&PaginatorResolver {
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
     * A resolver of SharePreview records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SharePreview>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SharePreview>
     */
    public static function modelClass(): string
    {
        return SharePreview::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SharePreview::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SharePreview::class);
    }

    /**
     * @param  Closure(JournalBuilder<SharePreview>): SharePreview  $read
     * @return SharePreviewResolver<SharePreview>&RecordResolver<SharePreview>
     */
    protected static function makeRecord(Closure $read): SharePreviewResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SharePreviewResolver<SharePreview>
             *
             * @implements RecordResolver<SharePreview>
             */
            class extends SharePreviewResolver implements RecordResolver
            {
                final public function resolve(): SharePreview
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SharePreview>): Option<SharePreview>  $read
     * @return SharePreviewResolver<Option<SharePreview>>&OptionResolver<SharePreview>
     */
    protected static function makeOption(Closure $read): SharePreviewResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SharePreviewResolver<Option<SharePreview>>
             *
             * @implements OptionResolver<SharePreview>
             */
            class extends SharePreviewResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SharePreview>): Collection<int, SharePreview>  $read
     * @return SharePreviewResolver<Collection<int, SharePreview>>&CollectionResolver<SharePreview>
     */
    protected static function makeCollection(Closure $read): SharePreviewResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SharePreviewResolver<Collection<int, SharePreview>>
             *
             * @implements CollectionResolver<SharePreview>
             */
            class extends SharePreviewResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SharePreview>): LengthAwarePaginator<int, SharePreview>  $read
     * @return SharePreviewResolver<LengthAwarePaginator<int, SharePreview>>&PaginatorResolver<SharePreview>
     */
    protected static function makePaginator(Closure $read): SharePreviewResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SharePreviewResolver<LengthAwarePaginator<int, SharePreview>>
             *
             * @implements PaginatorResolver<SharePreview>
             */
            class extends SharePreviewResolver implements PaginatorResolver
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
        $query = $this->readQuery(SharePreview::query());

        return $this->readFrom($query);
    }
}
