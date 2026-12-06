<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\HostMachineFolder;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\HostMachineFolderResolver;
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
 * The standard makers of HostMachineFolderResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<HostMachineFolder>
 *
 * @phpstan-type HostMachineFolderRecordResult HostMachineFolderResolver<HostMachineFolder>&RecordResolver<HostMachineFolder>
 * @phpstan-type HostMachineFolderOptionResult HostMachineFolderResolver<Option<HostMachineFolder>>&OptionResolver<HostMachineFolder>
 * @phpstan-type HostMachineFolderCollectionResult HostMachineFolderResolver<Collection<int, HostMachineFolder>>&CollectionResolver<HostMachineFolder>
 * @phpstan-type HostMachineFolderPaginatorResult HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>>&PaginatorResolver<HostMachineFolder>
 */
trait HostMachineFolderResolverMakers
{
    /**
     * @use ResolvesRecords<HostMachineFolder, HostMachineFolderRecordResult, HostMachineFolderOptionResult, HostMachineFolderCollectionResult, HostMachineFolderPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>
     */
    protected static function scopeOneById(string $id): HostMachineFolderResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>
     */
    protected static function scopeOptionalById(string $id): HostMachineFolderResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>
     */
    protected static function scopeManyById(string ...$ids): HostMachineFolderResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): HostMachineFolderResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<HostMachineFolder>): mixed) | RecordScope<HostMachineFolder>  $scope
     * @return HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>
     */
    public static function oneInScope(callable|RecordScope $scope): HostMachineFolderResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HostMachineFolder>): mixed) | RecordScope<HostMachineFolder>  $scope
     * @return HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>
     */
    public static function optionalInScope(callable|RecordScope $scope): HostMachineFolderResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HostMachineFolder>): mixed) | RecordScope<HostMachineFolder>  $scope
     * @return HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>
     */
    public static function manyInScope(callable|RecordScope $scope): HostMachineFolderResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<HostMachineFolder>): mixed) | RecordScope<HostMachineFolder>  $scope
     * @return HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): HostMachineFolderResolver&PaginatorResolver {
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
     * A resolver of HostMachineFolder records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<HostMachineFolder>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<HostMachineFolder>
     */
    public static function modelClass(): string
    {
        return HostMachineFolder::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(HostMachineFolder::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(HostMachineFolder::class);
    }

    /**
     * @param  Closure(JournalBuilder<HostMachineFolder>): HostMachineFolder  $read
     * @return HostMachineFolderResolver<HostMachineFolder>&RecordResolver<HostMachineFolder>
     */
    protected static function makeRecord(Closure $read): HostMachineFolderResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends HostMachineFolderResolver<HostMachineFolder>
             *
             * @implements RecordResolver<HostMachineFolder>
             */
            class extends HostMachineFolderResolver implements RecordResolver
            {
                final public function resolve(): HostMachineFolder
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HostMachineFolder>): Option<HostMachineFolder>  $read
     * @return HostMachineFolderResolver<Option<HostMachineFolder>>&OptionResolver<HostMachineFolder>
     */
    protected static function makeOption(Closure $read): HostMachineFolderResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends HostMachineFolderResolver<Option<HostMachineFolder>>
             *
             * @implements OptionResolver<HostMachineFolder>
             */
            class extends HostMachineFolderResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HostMachineFolder>): Collection<int, HostMachineFolder>  $read
     * @return HostMachineFolderResolver<Collection<int, HostMachineFolder>>&CollectionResolver<HostMachineFolder>
     */
    protected static function makeCollection(Closure $read): HostMachineFolderResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends HostMachineFolderResolver<Collection<int, HostMachineFolder>>
             *
             * @implements CollectionResolver<HostMachineFolder>
             */
            class extends HostMachineFolderResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<HostMachineFolder>): LengthAwarePaginator<int, HostMachineFolder>  $read
     * @return HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>>&PaginatorResolver<HostMachineFolder>
     */
    protected static function makePaginator(Closure $read): HostMachineFolderResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>>
             *
             * @implements PaginatorResolver<HostMachineFolder>
             */
            class extends HostMachineFolderResolver implements PaginatorResolver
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
        $query = $this->readQuery(HostMachineFolder::query());

        return $this->readFrom($query);
    }
}
