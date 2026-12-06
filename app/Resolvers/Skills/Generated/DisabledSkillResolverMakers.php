<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Models\DisabledSkill;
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
 * The standard makers of DisabledSkillResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<DisabledSkill>
 *
 * @phpstan-type DisabledSkillRecordResult DisabledSkillResolver<DisabledSkill>&RecordResolver<DisabledSkill>
 * @phpstan-type DisabledSkillOptionResult DisabledSkillResolver<Option<DisabledSkill>>&OptionResolver<DisabledSkill>
 * @phpstan-type DisabledSkillCollectionResult DisabledSkillResolver<Collection<int, DisabledSkill>>&CollectionResolver<DisabledSkill>
 * @phpstan-type DisabledSkillPaginatorResult DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>&PaginatorResolver<DisabledSkill>
 */
trait DisabledSkillResolverMakers
{
    /**
     * @use ResolvesRecords<DisabledSkill, DisabledSkillRecordResult, DisabledSkillOptionResult, DisabledSkillCollectionResult, DisabledSkillPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>
     */
    protected static function scopeOneById(string $id): DisabledSkillResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>
     */
    protected static function scopeOptionalById(string $id): DisabledSkillResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>
     */
    protected static function scopeManyById(string ...$ids): DisabledSkillResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DisabledSkillResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>
     */
    public static function oneInScope(callable|RecordScope $scope): DisabledSkillResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>
     */
    public static function optionalInScope(callable|RecordScope $scope): DisabledSkillResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>
     */
    public static function manyInScope(callable|RecordScope $scope): DisabledSkillResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DisabledSkillResolver&PaginatorResolver {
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
     * A resolver of DisabledSkill records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<DisabledSkill>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<DisabledSkill>
     */
    public static function modelClass(): string
    {
        return DisabledSkill::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(DisabledSkill::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(DisabledSkill::class);
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): DisabledSkill  $read
     * @return DisabledSkillResolver<DisabledSkill>&RecordResolver<DisabledSkill>
     */
    protected static function makeRecord(Closure $read): DisabledSkillResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DisabledSkillResolver<DisabledSkill>
             *
             * @implements RecordResolver<DisabledSkill>
             */
            class extends DisabledSkillResolver implements RecordResolver
            {
                final public function resolve(): DisabledSkill
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): Option<DisabledSkill>  $read
     * @return DisabledSkillResolver<Option<DisabledSkill>>&OptionResolver<DisabledSkill>
     */
    protected static function makeOption(Closure $read): DisabledSkillResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DisabledSkillResolver<Option<DisabledSkill>>
             *
             * @implements OptionResolver<DisabledSkill>
             */
            class extends DisabledSkillResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): Collection<int, DisabledSkill>  $read
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>>&CollectionResolver<DisabledSkill>
     */
    protected static function makeCollection(Closure $read): DisabledSkillResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DisabledSkillResolver<Collection<int, DisabledSkill>>
             *
             * @implements CollectionResolver<DisabledSkill>
             */
            class extends DisabledSkillResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): LengthAwarePaginator<int, DisabledSkill>  $read
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>&PaginatorResolver<DisabledSkill>
     */
    protected static function makePaginator(Closure $read): DisabledSkillResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>
             *
             * @implements PaginatorResolver<DisabledSkill>
             */
            class extends DisabledSkillResolver implements PaginatorResolver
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
        $query = $this->readQuery(DisabledSkill::query());

        return $this->readFrom($query);
    }
}
