<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Scopes\HandedSessionGenerationScope;
use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\Resolver;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type SkillGenerationRecordResult SkillGenerationResolver<SkillGeneration>&RecordResolver<SkillGeneration>
 * @phpstan-type SkillGenerationOptionResult SkillGenerationResolver<Option<SkillGeneration>>&OptionResolver<SkillGeneration>
 * @phpstan-type SkillGenerationCollectionResult SkillGenerationResolver<Collection<int, SkillGeneration>>&CollectionResolver<SkillGeneration>
 * @phpstan-type SkillGenerationPaginatorResult SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>>&PaginatorResolver<SkillGeneration>
 *
 * @implements ResolvesRecordsContract<SkillGeneration>
 */
abstract class SkillGenerationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<SkillGeneration, SkillGenerationRecordResult, SkillGenerationOptionResult, SkillGenerationCollectionResult, SkillGenerationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration>
     */
    public static function oneById(string $id): SkillGenerationResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>
     */
    public static function optionalById(string $id): SkillGenerationResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration>
     */
    public static function manyById(string ...$ids): SkillGenerationResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * @return SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration>
     */
    public static function pageById(RecordPage $page, string ...$ids): SkillGenerationResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<SkillGeneration>): mixed) | RecordScope<SkillGeneration>  $scope
     * @return SkillGenerationResolver<SkillGeneration> & RecordResolver<SkillGeneration>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillGenerationResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillGeneration>): mixed) | RecordScope<SkillGeneration>  $scope
     * @return SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillGenerationResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillGeneration>): mixed) | RecordScope<SkillGeneration>  $scope
     * @return SkillGenerationResolver<Collection<int, SkillGeneration>> & CollectionResolver<SkillGeneration>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillGenerationResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillGeneration>): mixed) | RecordScope<SkillGeneration>  $scope
     * @return SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>> & PaginatorResolver<SkillGeneration>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillGenerationResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

    /**
     * The newest generation, ready or not; none before the first.
     *
     * @return SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>
     */
    public static function latest(): SkillGenerationResolver&OptionResolver
    {
        return self::withScope(self::newestFirst(...))->optional();
    }

    /**
     * The newest generation that is ready to hand out; none before the first.
     *
     * @return SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>
     */
    public static function latestReady(): SkillGenerationResolver&OptionResolver
    {
        return self::withScope(new ReadyGenerationScope())->optional();
    }

    /**
     * The generation a session was handed at its start; none when it was handed none.
     *
     * @param  AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>  $sessionResolver
     * @return SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>
     */
    public static function handedTo(
        AgentSessionResolver&RecordResolver $sessionResolver,
    ): SkillGenerationResolver&OptionResolver {
        return self::withScope(new HandedSessionGenerationScope($sessionResolver))->optional();
    }

    /**
     * The read is given the SkillGeneration records the caller may read.
     *
     * @param  Closure(JournalBuilder<SkillGeneration>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<SkillGeneration>
     */
    public static function modelClass(): string
    {
        return SkillGeneration::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillGeneration::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillGeneration::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillGeneration>): SkillGeneration  $read
     * @return SkillGenerationResolver<SkillGeneration>&RecordResolver<SkillGeneration>
     */
    protected static function makeRecord(Closure $read): SkillGenerationResolver&RecordResolver
    {
        return new
            /**
             * @extends SkillGenerationResolver<SkillGeneration>
             *
             * @implements RecordResolver<SkillGeneration>
             */
            class($read) extends SkillGenerationResolver implements RecordResolver
            {
                final public function resolve(): SkillGeneration
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillGeneration>): Option<SkillGeneration>  $read
     * @return SkillGenerationResolver<Option<SkillGeneration>>&OptionResolver<SkillGeneration>
     */
    protected static function makeOption(Closure $read): SkillGenerationResolver&OptionResolver
    {
        return new
            /**
             * @extends SkillGenerationResolver<Option<SkillGeneration>>
             *
             * @implements OptionResolver<SkillGeneration>
             */
            class($read) extends SkillGenerationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillGeneration>): Collection<int, SkillGeneration>  $read
     * @return SkillGenerationResolver<Collection<int, SkillGeneration>>&CollectionResolver<SkillGeneration>
     */
    protected static function makeCollection(Closure $read): SkillGenerationResolver&CollectionResolver
    {
        return new
            /**
             * @extends SkillGenerationResolver<Collection<int, SkillGeneration>>
             *
             * @implements CollectionResolver<SkillGeneration>
             */
            class($read) extends SkillGenerationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillGeneration>): LengthAwarePaginator<int, SkillGeneration>  $read
     * @return SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>>&PaginatorResolver<SkillGeneration>
     */
    protected static function makePaginator(Closure $read): SkillGenerationResolver&PaginatorResolver
    {
        return new
            /**
             * @extends SkillGenerationResolver<LengthAwarePaginator<int, SkillGeneration>>
             *
             * @implements PaginatorResolver<SkillGeneration>
             */
            class($read) extends SkillGenerationResolver implements PaginatorResolver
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
        return ($this->read)(SkillGeneration::query());
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    private static function newestFirst(JournalBuilder $query): void
    {
        $query->newestFirst();
    }
}
