<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Models\SkillRevision;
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
 * The standard makers of SkillRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SkillRevision>
 *
 * @phpstan-type SkillRevisionRecordResult SkillRevisionResolver<SkillRevision>&RecordResolver<SkillRevision>
 * @phpstan-type SkillRevisionOptionResult SkillRevisionResolver<Option<SkillRevision>>&OptionResolver<SkillRevision>
 * @phpstan-type SkillRevisionCollectionResult SkillRevisionResolver<Collection<int, SkillRevision>>&CollectionResolver<SkillRevision>
 * @phpstan-type SkillRevisionPaginatorResult SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>>&PaginatorResolver<SkillRevision>
 */
trait SkillRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<SkillRevision, SkillRevisionRecordResult, SkillRevisionOptionResult, SkillRevisionCollectionResult, SkillRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>
     */
    protected static function scopeOneById(string $id): SkillRevisionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>
     */
    protected static function scopeOptionalById(string $id): SkillRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>
     */
    protected static function scopeManyById(string ...$ids): SkillRevisionResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SkillRevisionResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRevision>): mixed) | RecordScope<SkillRevision>  $scope
     * @return SkillRevisionResolver<SkillRevision> & RecordResolver<SkillRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillRevisionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRevision>): mixed) | RecordScope<SkillRevision>  $scope
     * @return SkillRevisionResolver<Option<SkillRevision>> & OptionResolver<SkillRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRevision>): mixed) | RecordScope<SkillRevision>  $scope
     * @return SkillRevisionResolver<Collection<int, SkillRevision>> & CollectionResolver<SkillRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillRevisionResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillRevision>): mixed) | RecordScope<SkillRevision>  $scope
     * @return SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>> & PaginatorResolver<SkillRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillRevisionResolver&PaginatorResolver {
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
     * A resolver of SkillRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SkillRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SkillRevision>
     */
    public static function modelClass(): string
    {
        return SkillRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRevision>): SkillRevision  $read
     * @return SkillRevisionResolver<SkillRevision>&RecordResolver<SkillRevision>
     */
    protected static function makeRecord(Closure $read): SkillRevisionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SkillRevisionResolver<SkillRevision>
             *
             * @implements RecordResolver<SkillRevision>
             */
            class extends SkillRevisionResolver implements RecordResolver
            {
                final public function resolve(): SkillRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRevision>): Option<SkillRevision>  $read
     * @return SkillRevisionResolver<Option<SkillRevision>>&OptionResolver<SkillRevision>
     */
    protected static function makeOption(Closure $read): SkillRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SkillRevisionResolver<Option<SkillRevision>>
             *
             * @implements OptionResolver<SkillRevision>
             */
            class extends SkillRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRevision>): Collection<int, SkillRevision>  $read
     * @return SkillRevisionResolver<Collection<int, SkillRevision>>&CollectionResolver<SkillRevision>
     */
    protected static function makeCollection(Closure $read): SkillRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SkillRevisionResolver<Collection<int, SkillRevision>>
             *
             * @implements CollectionResolver<SkillRevision>
             */
            class extends SkillRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRevision>): LengthAwarePaginator<int, SkillRevision>  $read
     * @return SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>>&PaginatorResolver<SkillRevision>
     */
    protected static function makePaginator(Closure $read): SkillRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SkillRevisionResolver<LengthAwarePaginator<int, SkillRevision>>
             *
             * @implements PaginatorResolver<SkillRevision>
             */
            class extends SkillRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(SkillRevision::query());

        return $this->readFrom($query);
    }
}
