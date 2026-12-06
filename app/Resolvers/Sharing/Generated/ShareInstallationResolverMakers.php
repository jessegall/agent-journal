<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareInstallationResolver;
use App\Sharing\Models\ShareInstallation;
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
 * The standard makers of ShareInstallationResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareInstallation>
 *
 * @phpstan-type ShareInstallationRecordResult ShareInstallationResolver<ShareInstallation>&RecordResolver<ShareInstallation>
 * @phpstan-type ShareInstallationOptionResult ShareInstallationResolver<Option<ShareInstallation>>&OptionResolver<ShareInstallation>
 * @phpstan-type ShareInstallationCollectionResult ShareInstallationResolver<Collection<int, ShareInstallation>>&CollectionResolver<ShareInstallation>
 * @phpstan-type ShareInstallationPaginatorResult ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>>&PaginatorResolver<ShareInstallation>
 */
trait ShareInstallationResolverMakers
{
    /**
     * @use ResolvesRecords<ShareInstallation, ShareInstallationRecordResult, ShareInstallationOptionResult, ShareInstallationCollectionResult, ShareInstallationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareInstallationResolver<ShareInstallation> & RecordResolver<ShareInstallation>
     */
    protected static function scopeOneById(string $id): ShareInstallationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareInstallationResolver<Option<ShareInstallation>> & OptionResolver<ShareInstallation>
     */
    protected static function scopeOptionalById(string $id): ShareInstallationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>> & CollectionResolver<ShareInstallation>
     */
    protected static function scopeManyById(string ...$ids): ShareInstallationResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>> & PaginatorResolver<ShareInstallation>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareInstallationResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShareInstallation>): mixed) | RecordScope<ShareInstallation>  $scope
     * @return ShareInstallationResolver<ShareInstallation> & RecordResolver<ShareInstallation>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareInstallationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareInstallation>): mixed) | RecordScope<ShareInstallation>  $scope
     * @return ShareInstallationResolver<Option<ShareInstallation>> & OptionResolver<ShareInstallation>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareInstallationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareInstallation>): mixed) | RecordScope<ShareInstallation>  $scope
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>> & CollectionResolver<ShareInstallation>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareInstallationResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareInstallation>): mixed) | RecordScope<ShareInstallation>  $scope
     * @return ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>> & PaginatorResolver<ShareInstallation>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareInstallationResolver&PaginatorResolver {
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
     * A resolver of ShareInstallation records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShareInstallation>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShareInstallation>
     */
    public static function modelClass(): string
    {
        return ShareInstallation::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareInstallation::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareInstallation::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareInstallation>): ShareInstallation  $read
     * @return ShareInstallationResolver<ShareInstallation>&RecordResolver<ShareInstallation>
     */
    protected static function makeRecord(Closure $read): ShareInstallationResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareInstallationResolver<ShareInstallation>
             *
             * @implements RecordResolver<ShareInstallation>
             */
            class extends ShareInstallationResolver implements RecordResolver
            {
                final public function resolve(): ShareInstallation
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareInstallation>): Option<ShareInstallation>  $read
     * @return ShareInstallationResolver<Option<ShareInstallation>>&OptionResolver<ShareInstallation>
     */
    protected static function makeOption(Closure $read): ShareInstallationResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareInstallationResolver<Option<ShareInstallation>>
             *
             * @implements OptionResolver<ShareInstallation>
             */
            class extends ShareInstallationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareInstallation>): Collection<int, ShareInstallation>  $read
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>>&CollectionResolver<ShareInstallation>
     */
    protected static function makeCollection(Closure $read): ShareInstallationResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareInstallationResolver<Collection<int, ShareInstallation>>
             *
             * @implements CollectionResolver<ShareInstallation>
             */
            class extends ShareInstallationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareInstallation>): LengthAwarePaginator<int, ShareInstallation>  $read
     * @return ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>>&PaginatorResolver<ShareInstallation>
     */
    protected static function makePaginator(Closure $read): ShareInstallationResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareInstallationResolver<LengthAwarePaginator<int, ShareInstallation>>
             *
             * @implements PaginatorResolver<ShareInstallation>
             */
            class extends ShareInstallationResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShareInstallation::query());

        return $this->readFrom($query);
    }
}
