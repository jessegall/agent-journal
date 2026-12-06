<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Records\Models\AssignmentRecord;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\AssignmentRecordResolver;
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
 * The standard makers of AssignmentRecordResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AssignmentRecord>
 *
 * @phpstan-type AssignmentRecordRecordResult AssignmentRecordResolver<AssignmentRecord>&RecordResolver<AssignmentRecord>
 * @phpstan-type AssignmentRecordOptionResult AssignmentRecordResolver<Option<AssignmentRecord>>&OptionResolver<AssignmentRecord>
 * @phpstan-type AssignmentRecordCollectionResult AssignmentRecordResolver<Collection<int, AssignmentRecord>>&CollectionResolver<AssignmentRecord>
 * @phpstan-type AssignmentRecordPaginatorResult AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>>&PaginatorResolver<AssignmentRecord>
 */
trait AssignmentRecordResolverMakers
{
    /**
     * @use ResolvesRecords<AssignmentRecord, AssignmentRecordRecordResult, AssignmentRecordOptionResult, AssignmentRecordCollectionResult, AssignmentRecordPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>
     */
    protected static function scopeOneById(string $id): AssignmentRecordResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>
     */
    protected static function scopeOptionalById(string $id): AssignmentRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>
     */
    protected static function scopeManyById(string ...$ids): AssignmentRecordResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AssignmentRecordResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AssignmentRecord>): mixed) | RecordScope<AssignmentRecord>  $scope
     * @return AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>
     */
    public static function oneInScope(callable|RecordScope $scope): AssignmentRecordResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AssignmentRecord>): mixed) | RecordScope<AssignmentRecord>  $scope
     * @return AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>
     */
    public static function optionalInScope(callable|RecordScope $scope): AssignmentRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AssignmentRecord>): mixed) | RecordScope<AssignmentRecord>  $scope
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>
     */
    public static function manyInScope(callable|RecordScope $scope): AssignmentRecordResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AssignmentRecord>): mixed) | RecordScope<AssignmentRecord>  $scope
     * @return AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AssignmentRecordResolver&PaginatorResolver {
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
     * A resolver of AssignmentRecord records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AssignmentRecord>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AssignmentRecord>
     */
    public static function modelClass(): string
    {
        return AssignmentRecord::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AssignmentRecord::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AssignmentRecord::class);
    }

    /**
     * @param  Closure(JournalBuilder<AssignmentRecord>): AssignmentRecord  $read
     * @return AssignmentRecordResolver<AssignmentRecord>&RecordResolver<AssignmentRecord>
     */
    protected static function makeRecord(Closure $read): AssignmentRecordResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AssignmentRecordResolver<AssignmentRecord>
             *
             * @implements RecordResolver<AssignmentRecord>
             */
            class extends AssignmentRecordResolver implements RecordResolver
            {
                final public function resolve(): AssignmentRecord
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AssignmentRecord>): Option<AssignmentRecord>  $read
     * @return AssignmentRecordResolver<Option<AssignmentRecord>>&OptionResolver<AssignmentRecord>
     */
    protected static function makeOption(Closure $read): AssignmentRecordResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AssignmentRecordResolver<Option<AssignmentRecord>>
             *
             * @implements OptionResolver<AssignmentRecord>
             */
            class extends AssignmentRecordResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AssignmentRecord>): Collection<int, AssignmentRecord>  $read
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>>&CollectionResolver<AssignmentRecord>
     */
    protected static function makeCollection(Closure $read): AssignmentRecordResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AssignmentRecordResolver<Collection<int, AssignmentRecord>>
             *
             * @implements CollectionResolver<AssignmentRecord>
             */
            class extends AssignmentRecordResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AssignmentRecord>): LengthAwarePaginator<int, AssignmentRecord>  $read
     * @return AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>>&PaginatorResolver<AssignmentRecord>
     */
    protected static function makePaginator(Closure $read): AssignmentRecordResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>>
             *
             * @implements PaginatorResolver<AssignmentRecord>
             */
            class extends AssignmentRecordResolver implements PaginatorResolver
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
        $query = $this->readQuery(AssignmentRecord::query());

        return $this->readFrom($query);
    }
}
