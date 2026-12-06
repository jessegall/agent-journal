<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareAuditResolver;
use App\Sharing\Models\ShareAudit;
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
 * The standard makers of ShareAuditResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareAudit>
 *
 * @phpstan-type ShareAuditRecordResult ShareAuditResolver<ShareAudit>&RecordResolver<ShareAudit>
 * @phpstan-type ShareAuditOptionResult ShareAuditResolver<Option<ShareAudit>>&OptionResolver<ShareAudit>
 * @phpstan-type ShareAuditCollectionResult ShareAuditResolver<Collection<int, ShareAudit>>&CollectionResolver<ShareAudit>
 * @phpstan-type ShareAuditPaginatorResult ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>>&PaginatorResolver<ShareAudit>
 */
trait ShareAuditResolverMakers
{
    /**
     * @use ResolvesRecords<ShareAudit, ShareAuditRecordResult, ShareAuditOptionResult, ShareAuditCollectionResult, ShareAuditPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>
     */
    protected static function scopeOneById(string $id): ShareAuditResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>
     */
    protected static function scopeOptionalById(string $id): ShareAuditResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>
     */
    protected static function scopeManyById(string ...$ids): ShareAuditResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareAuditResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShareAudit>): mixed) | RecordScope<ShareAudit>  $scope
     * @return ShareAuditResolver<ShareAudit> & RecordResolver<ShareAudit>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareAuditResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareAudit>): mixed) | RecordScope<ShareAudit>  $scope
     * @return ShareAuditResolver<Option<ShareAudit>> & OptionResolver<ShareAudit>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareAuditResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareAudit>): mixed) | RecordScope<ShareAudit>  $scope
     * @return ShareAuditResolver<Collection<int, ShareAudit>> & CollectionResolver<ShareAudit>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareAuditResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareAudit>): mixed) | RecordScope<ShareAudit>  $scope
     * @return ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>> & PaginatorResolver<ShareAudit>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareAuditResolver&PaginatorResolver {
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
     * A resolver of ShareAudit records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShareAudit>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShareAudit>
     */
    public static function modelClass(): string
    {
        return ShareAudit::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareAudit::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareAudit::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareAudit>): ShareAudit  $read
     * @return ShareAuditResolver<ShareAudit>&RecordResolver<ShareAudit>
     */
    protected static function makeRecord(Closure $read): ShareAuditResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareAuditResolver<ShareAudit>
             *
             * @implements RecordResolver<ShareAudit>
             */
            class extends ShareAuditResolver implements RecordResolver
            {
                final public function resolve(): ShareAudit
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareAudit>): Option<ShareAudit>  $read
     * @return ShareAuditResolver<Option<ShareAudit>>&OptionResolver<ShareAudit>
     */
    protected static function makeOption(Closure $read): ShareAuditResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareAuditResolver<Option<ShareAudit>>
             *
             * @implements OptionResolver<ShareAudit>
             */
            class extends ShareAuditResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareAudit>): Collection<int, ShareAudit>  $read
     * @return ShareAuditResolver<Collection<int, ShareAudit>>&CollectionResolver<ShareAudit>
     */
    protected static function makeCollection(Closure $read): ShareAuditResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareAuditResolver<Collection<int, ShareAudit>>
             *
             * @implements CollectionResolver<ShareAudit>
             */
            class extends ShareAuditResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareAudit>): LengthAwarePaginator<int, ShareAudit>  $read
     * @return ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>>&PaginatorResolver<ShareAudit>
     */
    protected static function makePaginator(Closure $read): ShareAuditResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareAuditResolver<LengthAwarePaginator<int, ShareAudit>>
             *
             * @implements PaginatorResolver<ShareAudit>
             */
            class extends ShareAuditResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShareAudit::query());

        return $this->readFrom($query);
    }
}
