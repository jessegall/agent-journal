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
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PhaseResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Phase>
 *
 * @phpstan-type PhaseRecordResult PhaseResolver<Phase>&RecordResolver<Phase>
 * @phpstan-type PhaseOptionResult PhaseResolver<Option<Phase>>&OptionResolver<Phase>
 * @phpstan-type PhaseCollectionResult PhaseResolver<Collection<int, Phase>>&CollectionResolver<Phase>
 * @phpstan-type PhasePaginatorResult PhaseResolver<LengthAwarePaginator<int, Phase>>&PaginatorResolver<Phase>
 */
trait PhaseResolverMakers
{
    /**
     * @use ResolvesRecords<Phase, PhaseRecordResult, PhaseOptionResult, PhaseCollectionResult, PhasePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PhaseResolver<Phase> & RecordResolver<Phase>
     */
    protected static function scopeOneById(string $id): PhaseResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return PhaseResolver<Option<Phase>> & OptionResolver<Phase>
     */
    protected static function scopeOptionalById(string $id): PhaseResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>
     */
    protected static function scopeManyById(string ...$ids): PhaseResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PhaseResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Phase>): mixed) | RecordScope<Phase>  $scope
     * @return PhaseResolver<Phase> & RecordResolver<Phase>
     */
    public static function oneInScope(callable|RecordScope $scope): PhaseResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Phase>): mixed) | RecordScope<Phase>  $scope
     * @return PhaseResolver<Option<Phase>> & OptionResolver<Phase>
     */
    public static function optionalInScope(callable|RecordScope $scope): PhaseResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Phase>): mixed) | RecordScope<Phase>  $scope
     * @return PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>
     */
    public static function manyInScope(callable|RecordScope $scope): PhaseResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Phase>): mixed) | RecordScope<Phase>  $scope
     * @return PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PhaseResolver&PaginatorResolver {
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
     * A resolver of Phase records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Phase>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Phase>
     */
    public static function modelClass(): string
    {
        return Phase::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Phase::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Phase::class);
    }

    /**
     * @param  Closure(JournalBuilder<Phase>): Phase  $read
     * @return PhaseResolver<Phase>&RecordResolver<Phase>
     */
    protected static function makeRecord(Closure $read): PhaseResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PhaseResolver<Phase>
             *
             * @implements RecordResolver<Phase>
             */
            class extends PhaseResolver implements RecordResolver
            {
                final public function resolve(): Phase
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Phase>): Option<Phase>  $read
     * @return PhaseResolver<Option<Phase>>&OptionResolver<Phase>
     */
    protected static function makeOption(Closure $read): PhaseResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PhaseResolver<Option<Phase>>
             *
             * @implements OptionResolver<Phase>
             */
            class extends PhaseResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Phase>): Collection<int, Phase>  $read
     * @return PhaseResolver<Collection<int, Phase>>&CollectionResolver<Phase>
     */
    protected static function makeCollection(Closure $read): PhaseResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PhaseResolver<Collection<int, Phase>>
             *
             * @implements CollectionResolver<Phase>
             */
            class extends PhaseResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Phase>): LengthAwarePaginator<int, Phase>  $read
     * @return PhaseResolver<LengthAwarePaginator<int, Phase>>&PaginatorResolver<Phase>
     */
    protected static function makePaginator(Closure $read): PhaseResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PhaseResolver<LengthAwarePaginator<int, Phase>>
             *
             * @implements PaginatorResolver<Phase>
             */
            class extends PhaseResolver implements PaginatorResolver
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
        $query = $this->readQuery(Phase::query());

        return $this->readFrom($query);
    }
}
