<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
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
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\PhaseCheckResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PhaseCheckResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PhaseCheck>
 *
 * @phpstan-type PhaseCheckRecordResult PhaseCheckResolver<PhaseCheck>&RecordResolver<PhaseCheck>
 * @phpstan-type PhaseCheckOptionResult PhaseCheckResolver<Option<PhaseCheck>>&OptionResolver<PhaseCheck>
 * @phpstan-type PhaseCheckCollectionResult PhaseCheckResolver<Collection<int, PhaseCheck>>&CollectionResolver<PhaseCheck>
 * @phpstan-type PhaseCheckPaginatorResult PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>>&PaginatorResolver<PhaseCheck>
 */
trait PhaseCheckResolverMakers
{
    /**
     * @use ResolvesRecords<PhaseCheck, PhaseCheckRecordResult, PhaseCheckOptionResult, PhaseCheckCollectionResult, PhaseCheckPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>
     */
    protected static function scopeOneById(string $id): PhaseCheckResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>
     */
    protected static function scopeOptionalById(string $id): PhaseCheckResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>
     */
    protected static function scopeManyById(string ...$ids): PhaseCheckResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PhaseCheckResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseCheck>): mixed) | RecordScope<PhaseCheck>  $scope
     * @return PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>
     */
    public static function oneInScope(callable|RecordScope $scope): PhaseCheckResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseCheck>): mixed) | RecordScope<PhaseCheck>  $scope
     * @return PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>
     */
    public static function optionalInScope(callable|RecordScope $scope): PhaseCheckResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseCheck>): mixed) | RecordScope<PhaseCheck>  $scope
     * @return PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>
     */
    public static function manyInScope(callable|RecordScope $scope): PhaseCheckResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseCheck>): mixed) | RecordScope<PhaseCheck>  $scope
     * @return PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PhaseCheckResolver&PaginatorResolver {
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
     * A resolver of PhaseCheck records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<PhaseCheck>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<PhaseCheck>
     */
    public static function modelClass(): string
    {
        return PhaseCheck::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PhaseCheck::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PhaseCheck::class);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseCheck>): PhaseCheck  $read
     * @return PhaseCheckResolver<PhaseCheck>&RecordResolver<PhaseCheck>
     */
    protected static function makeRecord(Closure $read): PhaseCheckResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PhaseCheckResolver<PhaseCheck>
             *
             * @implements RecordResolver<PhaseCheck>
             */
            class extends PhaseCheckResolver implements RecordResolver
            {
                final public function resolve(): PhaseCheck
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseCheck>): Option<PhaseCheck>  $read
     * @return PhaseCheckResolver<Option<PhaseCheck>>&OptionResolver<PhaseCheck>
     */
    protected static function makeOption(Closure $read): PhaseCheckResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PhaseCheckResolver<Option<PhaseCheck>>
             *
             * @implements OptionResolver<PhaseCheck>
             */
            class extends PhaseCheckResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseCheck>): Collection<int, PhaseCheck>  $read
     * @return PhaseCheckResolver<Collection<int, PhaseCheck>>&CollectionResolver<PhaseCheck>
     */
    protected static function makeCollection(Closure $read): PhaseCheckResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PhaseCheckResolver<Collection<int, PhaseCheck>>
             *
             * @implements CollectionResolver<PhaseCheck>
             */
            class extends PhaseCheckResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseCheck>): LengthAwarePaginator<int, PhaseCheck>  $read
     * @return PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>>&PaginatorResolver<PhaseCheck>
     */
    protected static function makePaginator(Closure $read): PhaseCheckResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>>
             *
             * @implements PaginatorResolver<PhaseCheck>
             */
            class extends PhaseCheckResolver implements PaginatorResolver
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
        $query = $this->readQuery(PhaseCheck::query());

        return $this->readFrom($query);
    }
}
