<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ScriptEditorBinding;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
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
 * The standard makers of ScriptEditorBindingResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ScriptEditorBinding>
 *
 * @phpstan-type ScriptEditorBindingRecordResult ScriptEditorBindingResolver<ScriptEditorBinding>&RecordResolver<ScriptEditorBinding>
 * @phpstan-type ScriptEditorBindingOptionResult ScriptEditorBindingResolver<Option<ScriptEditorBinding>>&OptionResolver<ScriptEditorBinding>
 * @phpstan-type ScriptEditorBindingCollectionResult ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>>&CollectionResolver<ScriptEditorBinding>
 * @phpstan-type ScriptEditorBindingPaginatorResult ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>>&PaginatorResolver<ScriptEditorBinding>
 */
trait ScriptEditorBindingResolverMakers
{
    /**
     * @use ResolvesRecords<ScriptEditorBinding, ScriptEditorBindingRecordResult, ScriptEditorBindingOptionResult, ScriptEditorBindingCollectionResult, ScriptEditorBindingPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>
     */
    protected static function scopeOneById(string $id): ScriptEditorBindingResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>
     */
    protected static function scopeOptionalById(string $id): ScriptEditorBindingResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>
     */
    protected static function scopeManyById(string ...$ids): ScriptEditorBindingResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ScriptEditorBindingResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptEditorBinding>): mixed) | RecordScope<ScriptEditorBinding>  $scope
     * @return ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>
     */
    public static function oneInScope(callable|RecordScope $scope): ScriptEditorBindingResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptEditorBinding>): mixed) | RecordScope<ScriptEditorBinding>  $scope
     * @return ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>
     */
    public static function optionalInScope(callable|RecordScope $scope): ScriptEditorBindingResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptEditorBinding>): mixed) | RecordScope<ScriptEditorBinding>  $scope
     * @return ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>
     */
    public static function manyInScope(callable|RecordScope $scope): ScriptEditorBindingResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ScriptEditorBinding>): mixed) | RecordScope<ScriptEditorBinding>  $scope
     * @return ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ScriptEditorBindingResolver&PaginatorResolver {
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
     * The read is given the ScriptEditorBinding records the caller may read.
     *
     * @param  Closure(JournalBuilder<ScriptEditorBinding>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ScriptEditorBinding>
     */
    public static function modelClass(): string
    {
        return ScriptEditorBinding::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ScriptEditorBinding::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ScriptEditorBinding::class);
    }

    /**
     * @param  Closure(JournalBuilder<ScriptEditorBinding>): ScriptEditorBinding  $read
     * @return ScriptEditorBindingResolver<ScriptEditorBinding>&RecordResolver<ScriptEditorBinding>
     */
    protected static function makeRecord(Closure $read): ScriptEditorBindingResolver&RecordResolver
    {
        return new
            /**
             * @extends ScriptEditorBindingResolver<ScriptEditorBinding>
             *
             * @implements RecordResolver<ScriptEditorBinding>
             */
            class($read) extends ScriptEditorBindingResolver implements RecordResolver
            {
                final public function resolve(): ScriptEditorBinding
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ScriptEditorBinding>): Option<ScriptEditorBinding>  $read
     * @return ScriptEditorBindingResolver<Option<ScriptEditorBinding>>&OptionResolver<ScriptEditorBinding>
     */
    protected static function makeOption(Closure $read): ScriptEditorBindingResolver&OptionResolver
    {
        return new
            /**
             * @extends ScriptEditorBindingResolver<Option<ScriptEditorBinding>>
             *
             * @implements OptionResolver<ScriptEditorBinding>
             */
            class($read) extends ScriptEditorBindingResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ScriptEditorBinding>): Collection<int, ScriptEditorBinding>  $read
     * @return ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>>&CollectionResolver<ScriptEditorBinding>
     */
    protected static function makeCollection(Closure $read): ScriptEditorBindingResolver&CollectionResolver
    {
        return new
            /**
             * @extends ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>>
             *
             * @implements CollectionResolver<ScriptEditorBinding>
             */
            class($read) extends ScriptEditorBindingResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ScriptEditorBinding>): LengthAwarePaginator<int, ScriptEditorBinding>  $read
     * @return ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>>&PaginatorResolver<ScriptEditorBinding>
     */
    protected static function makePaginator(Closure $read): ScriptEditorBindingResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>>
             *
             * @implements PaginatorResolver<ScriptEditorBinding>
             */
            class($read) extends ScriptEditorBindingResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ScriptEditorBinding::query());

        return ($this->read)($query);
    }
}
