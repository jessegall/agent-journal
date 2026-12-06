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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>
     */
    protected static function scopeOptionalById(string $id): DisabledSkillResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>
     */
    protected static function scopeManyById(string ...$ids): DisabledSkillResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DisabledSkillResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<DisabledSkill> & RecordResolver<DisabledSkill>
     */
    public static function oneInScope(callable|RecordScope $scope): DisabledSkillResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<Option<DisabledSkill>> & OptionResolver<DisabledSkill>
     */
    public static function optionalInScope(callable|RecordScope $scope): DisabledSkillResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>> & CollectionResolver<DisabledSkill>
     */
    public static function manyInScope(callable|RecordScope $scope): DisabledSkillResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DisabledSkill>): mixed) | RecordScope<DisabledSkill>  $scope
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>> & PaginatorResolver<DisabledSkill>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DisabledSkillResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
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
     * The read is given the DisabledSkill records the caller may read.
     *
     * @param  Closure(JournalBuilder<DisabledSkill>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends DisabledSkillResolver<DisabledSkill>
             *
             * @implements RecordResolver<DisabledSkill>
             */
            class($read) extends DisabledSkillResolver implements RecordResolver
            {
                final public function resolve(): DisabledSkill
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): Option<DisabledSkill>  $read
     * @return DisabledSkillResolver<Option<DisabledSkill>>&OptionResolver<DisabledSkill>
     */
    protected static function makeOption(Closure $read): DisabledSkillResolver&OptionResolver
    {
        return new
            /**
             * @extends DisabledSkillResolver<Option<DisabledSkill>>
             *
             * @implements OptionResolver<DisabledSkill>
             */
            class($read) extends DisabledSkillResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): Collection<int, DisabledSkill>  $read
     * @return DisabledSkillResolver<Collection<int, DisabledSkill>>&CollectionResolver<DisabledSkill>
     */
    protected static function makeCollection(Closure $read): DisabledSkillResolver&CollectionResolver
    {
        return new
            /**
             * @extends DisabledSkillResolver<Collection<int, DisabledSkill>>
             *
             * @implements CollectionResolver<DisabledSkill>
             */
            class($read) extends DisabledSkillResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<DisabledSkill>): LengthAwarePaginator<int, DisabledSkill>  $read
     * @return DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>&PaginatorResolver<DisabledSkill>
     */
    protected static function makePaginator(Closure $read): DisabledSkillResolver&PaginatorResolver
    {
        return new
            /**
             * @extends DisabledSkillResolver<LengthAwarePaginator<int, DisabledSkill>>
             *
             * @implements PaginatorResolver<DisabledSkill>
             */
            class($read) extends DisabledSkillResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };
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
        $query = $this->queryAsAsked(DisabledSkill::query());

        return ($this->read)($query);
    }
}
