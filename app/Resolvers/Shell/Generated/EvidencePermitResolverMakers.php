<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\EvidencePermitResolver;
use App\Shell\Models\EvidencePermit;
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
 * The standard makers of EvidencePermitResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<EvidencePermit>
 *
 * @phpstan-type EvidencePermitRecordResult EvidencePermitResolver<EvidencePermit>&RecordResolver<EvidencePermit>
 * @phpstan-type EvidencePermitOptionResult EvidencePermitResolver<Option<EvidencePermit>>&OptionResolver<EvidencePermit>
 * @phpstan-type EvidencePermitCollectionResult EvidencePermitResolver<Collection<int, EvidencePermit>>&CollectionResolver<EvidencePermit>
 * @phpstan-type EvidencePermitPaginatorResult EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>>&PaginatorResolver<EvidencePermit>
 */
trait EvidencePermitResolverMakers
{
    /**
     * @use ResolvesRecords<EvidencePermit, EvidencePermitRecordResult, EvidencePermitOptionResult, EvidencePermitCollectionResult, EvidencePermitPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return EvidencePermitResolver<EvidencePermit> & RecordResolver<EvidencePermit>
     */
    protected static function scopeOneById(string $id): EvidencePermitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EvidencePermitResolver<Option<EvidencePermit>> & OptionResolver<EvidencePermit>
     */
    protected static function scopeOptionalById(string $id): EvidencePermitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return EvidencePermitResolver<Collection<int, EvidencePermit>> & CollectionResolver<EvidencePermit>
     */
    protected static function scopeManyById(string ...$ids): EvidencePermitResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>> & PaginatorResolver<EvidencePermit>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): EvidencePermitResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<EvidencePermit>): mixed) | RecordScope<EvidencePermit>  $scope
     * @return EvidencePermitResolver<EvidencePermit> & RecordResolver<EvidencePermit>
     */
    public static function oneInScope(callable|RecordScope $scope): EvidencePermitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidencePermit>): mixed) | RecordScope<EvidencePermit>  $scope
     * @return EvidencePermitResolver<Option<EvidencePermit>> & OptionResolver<EvidencePermit>
     */
    public static function optionalInScope(callable|RecordScope $scope): EvidencePermitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidencePermit>): mixed) | RecordScope<EvidencePermit>  $scope
     * @return EvidencePermitResolver<Collection<int, EvidencePermit>> & CollectionResolver<EvidencePermit>
     */
    public static function manyInScope(callable|RecordScope $scope): EvidencePermitResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<EvidencePermit>): mixed) | RecordScope<EvidencePermit>  $scope
     * @return EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>> & PaginatorResolver<EvidencePermit>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): EvidencePermitResolver&PaginatorResolver {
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
     * A resolver of EvidencePermit records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<EvidencePermit>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<EvidencePermit>
     */
    public static function modelClass(): string
    {
        return EvidencePermit::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(EvidencePermit::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(EvidencePermit::class);
    }

    /**
     * @param  Closure(JournalBuilder<EvidencePermit>): EvidencePermit  $read
     * @return EvidencePermitResolver<EvidencePermit>&RecordResolver<EvidencePermit>
     */
    protected static function makeRecord(Closure $read): EvidencePermitResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends EvidencePermitResolver<EvidencePermit>
             *
             * @implements RecordResolver<EvidencePermit>
             */
            class extends EvidencePermitResolver implements RecordResolver
            {
                final public function resolve(): EvidencePermit
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidencePermit>): Option<EvidencePermit>  $read
     * @return EvidencePermitResolver<Option<EvidencePermit>>&OptionResolver<EvidencePermit>
     */
    protected static function makeOption(Closure $read): EvidencePermitResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends EvidencePermitResolver<Option<EvidencePermit>>
             *
             * @implements OptionResolver<EvidencePermit>
             */
            class extends EvidencePermitResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidencePermit>): Collection<int, EvidencePermit>  $read
     * @return EvidencePermitResolver<Collection<int, EvidencePermit>>&CollectionResolver<EvidencePermit>
     */
    protected static function makeCollection(Closure $read): EvidencePermitResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends EvidencePermitResolver<Collection<int, EvidencePermit>>
             *
             * @implements CollectionResolver<EvidencePermit>
             */
            class extends EvidencePermitResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<EvidencePermit>): LengthAwarePaginator<int, EvidencePermit>  $read
     * @return EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>>&PaginatorResolver<EvidencePermit>
     */
    protected static function makePaginator(Closure $read): EvidencePermitResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>>
             *
             * @implements PaginatorResolver<EvidencePermit>
             */
            class extends EvidencePermitResolver implements PaginatorResolver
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
        $query = $this->readQuery(EvidencePermit::query());

        return $this->readFrom($query);
    }
}
