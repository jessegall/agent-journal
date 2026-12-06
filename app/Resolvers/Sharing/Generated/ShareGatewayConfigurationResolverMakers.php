<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Models\ShareGatewayConfiguration;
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
 * The standard makers of ShareGatewayConfigurationResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareGatewayConfiguration>
 *
 * @phpstan-type ShareGatewayConfigurationRecordResult ShareGatewayConfigurationResolver<ShareGatewayConfiguration>&RecordResolver<ShareGatewayConfiguration>
 * @phpstan-type ShareGatewayConfigurationOptionResult ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>&OptionResolver<ShareGatewayConfiguration>
 * @phpstan-type ShareGatewayConfigurationCollectionResult ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>&CollectionResolver<ShareGatewayConfiguration>
 * @phpstan-type ShareGatewayConfigurationPaginatorResult ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>>&PaginatorResolver<ShareGatewayConfiguration>
 */
trait ShareGatewayConfigurationResolverMakers
{
    /**
     * @use ResolvesRecords<ShareGatewayConfiguration, ShareGatewayConfigurationRecordResult, ShareGatewayConfigurationOptionResult, ShareGatewayConfigurationCollectionResult, ShareGatewayConfigurationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>
     */
    protected static function scopeOneById(string $id): ShareGatewayConfigurationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>
     */
    protected static function scopeOptionalById(string $id): ShareGatewayConfigurationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>
     */
    protected static function scopeManyById(string ...$ids): ShareGatewayConfigurationResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareGatewayConfigurationResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayConfiguration>): mixed) | RecordScope<ShareGatewayConfiguration>  $scope
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareGatewayConfigurationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayConfiguration>): mixed) | RecordScope<ShareGatewayConfiguration>  $scope
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareGatewayConfigurationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayConfiguration>): mixed) | RecordScope<ShareGatewayConfiguration>  $scope
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareGatewayConfigurationResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayConfiguration>): mixed) | RecordScope<ShareGatewayConfiguration>  $scope
     * @return ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareGatewayConfigurationResolver&PaginatorResolver {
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
     * A resolver of ShareGatewayConfiguration records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShareGatewayConfiguration>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShareGatewayConfiguration>
     */
    public static function modelClass(): string
    {
        return ShareGatewayConfiguration::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareGatewayConfiguration::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareGatewayConfiguration::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayConfiguration>): ShareGatewayConfiguration  $read
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration>&RecordResolver<ShareGatewayConfiguration>
     */
    protected static function makeRecord(Closure $read): ShareGatewayConfigurationResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayConfigurationResolver<ShareGatewayConfiguration>
             *
             * @implements RecordResolver<ShareGatewayConfiguration>
             */
            class extends ShareGatewayConfigurationResolver implements RecordResolver
            {
                final public function resolve(): ShareGatewayConfiguration
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayConfiguration>): Option<ShareGatewayConfiguration>  $read
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>&OptionResolver<ShareGatewayConfiguration>
     */
    protected static function makeOption(Closure $read): ShareGatewayConfigurationResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>
             *
             * @implements OptionResolver<ShareGatewayConfiguration>
             */
            class extends ShareGatewayConfigurationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayConfiguration>): Collection<int, ShareGatewayConfiguration>  $read
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>&CollectionResolver<ShareGatewayConfiguration>
     */
    protected static function makeCollection(Closure $read): ShareGatewayConfigurationResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>
             *
             * @implements CollectionResolver<ShareGatewayConfiguration>
             */
            class extends ShareGatewayConfigurationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayConfiguration>): LengthAwarePaginator<int, ShareGatewayConfiguration>  $read
     * @return ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>>&PaginatorResolver<ShareGatewayConfiguration>
     */
    protected static function makePaginator(Closure $read): ShareGatewayConfigurationResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>>
             *
             * @implements PaginatorResolver<ShareGatewayConfiguration>
             */
            class extends ShareGatewayConfigurationResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShareGatewayConfiguration::query());

        return $this->readFrom($query);
    }
}
