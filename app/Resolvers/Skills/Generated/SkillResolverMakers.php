<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Models\Skill;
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
 * The standard makers of SkillResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Skill>
 *
 * @phpstan-type SkillRecordResult SkillResolver<Skill>&RecordResolver<Skill>
 * @phpstan-type SkillOptionResult SkillResolver<Option<Skill>>&OptionResolver<Skill>
 * @phpstan-type SkillCollectionResult SkillResolver<Collection<int, Skill>>&CollectionResolver<Skill>
 * @phpstan-type SkillPaginatorResult SkillResolver<LengthAwarePaginator<int, Skill>>&PaginatorResolver<Skill>
 */
trait SkillResolverMakers
{
    /**
     * @use ResolvesRecords<Skill, SkillRecordResult, SkillOptionResult, SkillCollectionResult, SkillPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillResolver<Skill> & RecordResolver<Skill>
     */
    protected static function scopeOneById(string $id): SkillResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillResolver<Option<Skill>> & OptionResolver<Skill>
     */
    protected static function scopeOptionalById(string $id): SkillResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>
     */
    protected static function scopeManyById(string ...$ids): SkillResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SkillResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Skill>): mixed) | RecordScope<Skill>  $scope
     * @return SkillResolver<Skill> & RecordResolver<Skill>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Skill>): mixed) | RecordScope<Skill>  $scope
     * @return SkillResolver<Option<Skill>> & OptionResolver<Skill>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Skill>): mixed) | RecordScope<Skill>  $scope
     * @return SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Skill>): mixed) | RecordScope<Skill>  $scope
     * @return SkillResolver<LengthAwarePaginator<int, Skill>> & PaginatorResolver<Skill>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillResolver&PaginatorResolver {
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
     * A resolver of Skill records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Skill>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Skill>
     */
    public static function modelClass(): string
    {
        return Skill::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Skill::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Skill::class);
    }

    /**
     * @param  Closure(JournalBuilder<Skill>): Skill  $read
     * @return SkillResolver<Skill>&RecordResolver<Skill>
     */
    protected static function makeRecord(Closure $read): SkillResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SkillResolver<Skill>
             *
             * @implements RecordResolver<Skill>
             */
            class extends SkillResolver implements RecordResolver
            {
                final public function resolve(): Skill
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Skill>): Option<Skill>  $read
     * @return SkillResolver<Option<Skill>>&OptionResolver<Skill>
     */
    protected static function makeOption(Closure $read): SkillResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SkillResolver<Option<Skill>>
             *
             * @implements OptionResolver<Skill>
             */
            class extends SkillResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Skill>): Collection<int, Skill>  $read
     * @return SkillResolver<Collection<int, Skill>>&CollectionResolver<Skill>
     */
    protected static function makeCollection(Closure $read): SkillResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SkillResolver<Collection<int, Skill>>
             *
             * @implements CollectionResolver<Skill>
             */
            class extends SkillResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Skill>): LengthAwarePaginator<int, Skill>  $read
     * @return SkillResolver<LengthAwarePaginator<int, Skill>>&PaginatorResolver<Skill>
     */
    protected static function makePaginator(Closure $read): SkillResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SkillResolver<LengthAwarePaginator<int, Skill>>
             *
             * @implements PaginatorResolver<Skill>
             */
            class extends SkillResolver implements PaginatorResolver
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
        $query = $this->readQuery(Skill::query());

        return $this->readFrom($query);
    }
}
