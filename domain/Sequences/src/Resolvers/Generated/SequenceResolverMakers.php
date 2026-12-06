<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers\Generated;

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
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of SequenceResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Sequence>
 *
 * @phpstan-type SequenceRecordResult SequenceResolver<Sequence>&RecordResolver<Sequence>
 * @phpstan-type SequenceOptionResult SequenceResolver<Option<Sequence>>&OptionResolver<Sequence>
 * @phpstan-type SequenceCollectionResult SequenceResolver<Collection<int, Sequence>>&CollectionResolver<Sequence>
 * @phpstan-type SequencePaginatorResult SequenceResolver<LengthAwarePaginator<int, Sequence>>&PaginatorResolver<Sequence>
 */
trait SequenceResolverMakers
{
    /**
     * @use ResolvesRecords<Sequence, SequenceRecordResult, SequenceOptionResult, SequenceCollectionResult, SequencePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SequenceResolver<Sequence> & RecordResolver<Sequence>
     */
    protected static function scopeOneById(string $id): SequenceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SequenceResolver<Option<Sequence>> & OptionResolver<Sequence>
     */
    protected static function scopeOptionalById(string $id): SequenceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SequenceResolver<Collection<int, Sequence>> & CollectionResolver<Sequence>
     */
    protected static function scopeManyById(string ...$ids): SequenceResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SequenceResolver<LengthAwarePaginator<int, Sequence>> & PaginatorResolver<Sequence>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SequenceResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Sequence>): mixed) | RecordScope<Sequence>  $scope
     * @return SequenceResolver<Sequence> & RecordResolver<Sequence>
     */
    public static function oneInScope(callable|RecordScope $scope): SequenceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Sequence>): mixed) | RecordScope<Sequence>  $scope
     * @return SequenceResolver<Option<Sequence>> & OptionResolver<Sequence>
     */
    public static function optionalInScope(callable|RecordScope $scope): SequenceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Sequence>): mixed) | RecordScope<Sequence>  $scope
     * @return SequenceResolver<Collection<int, Sequence>> & CollectionResolver<Sequence>
     */
    public static function manyInScope(callable|RecordScope $scope): SequenceResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Sequence>): mixed) | RecordScope<Sequence>  $scope
     * @return SequenceResolver<LengthAwarePaginator<int, Sequence>> & PaginatorResolver<Sequence>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SequenceResolver&PaginatorResolver {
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
     * A resolver of Sequence records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Sequence>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Sequence>
     */
    public static function modelClass(): string
    {
        return Sequence::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Sequence::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Sequence::class);
    }

    /**
     * @param  Closure(JournalBuilder<Sequence>): Sequence  $read
     * @return SequenceResolver<Sequence>&RecordResolver<Sequence>
     */
    protected static function makeRecord(Closure $read): SequenceResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SequenceResolver<Sequence>
             *
             * @implements RecordResolver<Sequence>
             */
            class extends SequenceResolver implements RecordResolver
            {
                final public function resolve(): Sequence
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Sequence>): Option<Sequence>  $read
     * @return SequenceResolver<Option<Sequence>>&OptionResolver<Sequence>
     */
    protected static function makeOption(Closure $read): SequenceResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SequenceResolver<Option<Sequence>>
             *
             * @implements OptionResolver<Sequence>
             */
            class extends SequenceResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Sequence>): Collection<int, Sequence>  $read
     * @return SequenceResolver<Collection<int, Sequence>>&CollectionResolver<Sequence>
     */
    protected static function makeCollection(Closure $read): SequenceResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SequenceResolver<Collection<int, Sequence>>
             *
             * @implements CollectionResolver<Sequence>
             */
            class extends SequenceResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Sequence>): LengthAwarePaginator<int, Sequence>  $read
     * @return SequenceResolver<LengthAwarePaginator<int, Sequence>>&PaginatorResolver<Sequence>
     */
    protected static function makePaginator(Closure $read): SequenceResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SequenceResolver<LengthAwarePaginator<int, Sequence>>
             *
             * @implements PaginatorResolver<Sequence>
             */
            class extends SequenceResolver implements PaginatorResolver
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
        $query = $this->readQuery(Sequence::query());

        return $this->readFrom($query);
    }
}
