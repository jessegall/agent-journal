<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\EvidenceReadResolver;
use App\Shell\Models\EvidenceRead;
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
 * The standard makers of EvidenceReadResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<EvidenceRead>
 *
 * @phpstan-type EvidenceReadRecordResult EvidenceReadResolver<EvidenceRead>&RecordResolver<EvidenceRead>
 * @phpstan-type EvidenceReadOptionResult EvidenceReadResolver<Option<EvidenceRead>>&OptionResolver<EvidenceRead>
 * @phpstan-type EvidenceReadCollectionResult EvidenceReadResolver<Collection<int, EvidenceRead>>&CollectionResolver<EvidenceRead>
 * @phpstan-type EvidenceReadPaginatorResult EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>>&PaginatorResolver<EvidenceRead>
 */
trait EvidenceReadResolverMakers
{
    /**
     * @use ResolvesRecords<EvidenceRead, EvidenceReadRecordResult, EvidenceReadOptionResult, EvidenceReadCollectionResult, EvidenceReadPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>
     */
    protected static function scopeOneById(string $id): EvidenceReadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>
     */
    protected static function scopeOptionalById(string $id): EvidenceReadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>
     */
    protected static function scopeManyById(string ...$ids): EvidenceReadResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): EvidenceReadResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<EvidenceRead>): mixed) | RecordScope<EvidenceRead>  $scope
     * @return EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>
     */
    public static function oneInScope(callable|RecordScope $scope): EvidenceReadResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidenceRead>): mixed) | RecordScope<EvidenceRead>  $scope
     * @return EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>
     */
    public static function optionalInScope(callable|RecordScope $scope): EvidenceReadResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidenceRead>): mixed) | RecordScope<EvidenceRead>  $scope
     * @return EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>
     */
    public static function manyInScope(callable|RecordScope $scope): EvidenceReadResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidenceRead>): mixed) | RecordScope<EvidenceRead>  $scope
     * @return EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): EvidenceReadResolver&PaginatorResolver {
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
     * A resolver of EvidenceRead records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<EvidenceRead>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<EvidenceRead>
     */
    public static function modelClass(): string
    {
        return EvidenceRead::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(EvidenceRead::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(EvidenceRead::class);
    }

    /**
     * @param  Closure(JournalBuilder<EvidenceRead>): EvidenceRead  $read
     * @return EvidenceReadResolver<EvidenceRead>&RecordResolver<EvidenceRead>
     */
    protected static function makeRecord(Closure $read): EvidenceReadResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends EvidenceReadResolver<EvidenceRead>
             *
             * @implements RecordResolver<EvidenceRead>
             */
            class extends EvidenceReadResolver implements RecordResolver
            {
                final public function resolve(): EvidenceRead
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidenceRead>): Option<EvidenceRead>  $read
     * @return EvidenceReadResolver<Option<EvidenceRead>>&OptionResolver<EvidenceRead>
     */
    protected static function makeOption(Closure $read): EvidenceReadResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends EvidenceReadResolver<Option<EvidenceRead>>
             *
             * @implements OptionResolver<EvidenceRead>
             */
            class extends EvidenceReadResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidenceRead>): Collection<int, EvidenceRead>  $read
     * @return EvidenceReadResolver<Collection<int, EvidenceRead>>&CollectionResolver<EvidenceRead>
     */
    protected static function makeCollection(Closure $read): EvidenceReadResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends EvidenceReadResolver<Collection<int, EvidenceRead>>
             *
             * @implements CollectionResolver<EvidenceRead>
             */
            class extends EvidenceReadResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidenceRead>): LengthAwarePaginator<int, EvidenceRead>  $read
     * @return EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>>&PaginatorResolver<EvidenceRead>
     */
    protected static function makePaginator(Closure $read): EvidenceReadResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>>
             *
             * @implements PaginatorResolver<EvidenceRead>
             */
            class extends EvidenceReadResolver implements PaginatorResolver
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
        $query = $this->readQuery(EvidenceRead::query());

        return $this->readFrom($query);
    }
}
