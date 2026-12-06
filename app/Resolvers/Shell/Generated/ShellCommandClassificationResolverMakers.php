<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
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
 * The standard makers of ShellCommandClassificationResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShellCommandClassification>
 *
 * @phpstan-type ShellCommandClassificationRecordResult ShellCommandClassificationResolver<ShellCommandClassification>&RecordResolver<ShellCommandClassification>
 * @phpstan-type ShellCommandClassificationOptionResult ShellCommandClassificationResolver<Option<ShellCommandClassification>>&OptionResolver<ShellCommandClassification>
 * @phpstan-type ShellCommandClassificationCollectionResult ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>&CollectionResolver<ShellCommandClassification>
 * @phpstan-type ShellCommandClassificationPaginatorResult ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>>&PaginatorResolver<ShellCommandClassification>
 */
trait ShellCommandClassificationResolverMakers
{
    /**
     * @use ResolvesRecords<ShellCommandClassification, ShellCommandClassificationRecordResult, ShellCommandClassificationOptionResult, ShellCommandClassificationCollectionResult, ShellCommandClassificationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShellCommandClassificationResolver<ShellCommandClassification> & RecordResolver<ShellCommandClassification>
     */
    protected static function scopeOneById(string $id): ShellCommandClassificationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>> & OptionResolver<ShellCommandClassification>
     */
    protected static function scopeOptionalById(string $id): ShellCommandClassificationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> & CollectionResolver<ShellCommandClassification>
     */
    protected static function scopeManyById(string ...$ids): ShellCommandClassificationResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>> & PaginatorResolver<ShellCommandClassification>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShellCommandClassificationResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ShellCommandClassification>): mixed) | RecordScope<ShellCommandClassification>  $scope
     * @return ShellCommandClassificationResolver<ShellCommandClassification> & RecordResolver<ShellCommandClassification>
     */
    public static function oneInScope(callable|RecordScope $scope): ShellCommandClassificationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellCommandClassification>): mixed) | RecordScope<ShellCommandClassification>  $scope
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>> & OptionResolver<ShellCommandClassification>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShellCommandClassificationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellCommandClassification>): mixed) | RecordScope<ShellCommandClassification>  $scope
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> & CollectionResolver<ShellCommandClassification>
     */
    public static function manyInScope(callable|RecordScope $scope): ShellCommandClassificationResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShellCommandClassification>): mixed) | RecordScope<ShellCommandClassification>  $scope
     * @return ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>> & PaginatorResolver<ShellCommandClassification>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShellCommandClassificationResolver&PaginatorResolver {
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
     * A resolver of ShellCommandClassification records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ShellCommandClassification>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ShellCommandClassification>
     */
    public static function modelClass(): string
    {
        return ShellCommandClassification::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShellCommandClassification::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShellCommandClassification::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShellCommandClassification>): ShellCommandClassification  $read
     * @return ShellCommandClassificationResolver<ShellCommandClassification>&RecordResolver<ShellCommandClassification>
     */
    protected static function makeRecord(Closure $read): ShellCommandClassificationResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ShellCommandClassificationResolver<ShellCommandClassification>
             *
             * @implements RecordResolver<ShellCommandClassification>
             */
            class extends ShellCommandClassificationResolver implements RecordResolver
            {
                final public function resolve(): ShellCommandClassification
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellCommandClassification>): Option<ShellCommandClassification>  $read
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>>&OptionResolver<ShellCommandClassification>
     */
    protected static function makeOption(Closure $read): ShellCommandClassificationResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ShellCommandClassificationResolver<Option<ShellCommandClassification>>
             *
             * @implements OptionResolver<ShellCommandClassification>
             */
            class extends ShellCommandClassificationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellCommandClassification>): Collection<int, ShellCommandClassification>  $read
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>&CollectionResolver<ShellCommandClassification>
     */
    protected static function makeCollection(Closure $read): ShellCommandClassificationResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>
             *
             * @implements CollectionResolver<ShellCommandClassification>
             */
            class extends ShellCommandClassificationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ShellCommandClassification>): LengthAwarePaginator<int, ShellCommandClassification>  $read
     * @return ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>>&PaginatorResolver<ShellCommandClassification>
     */
    protected static function makePaginator(Closure $read): ShellCommandClassificationResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>>
             *
             * @implements PaginatorResolver<ShellCommandClassification>
             */
            class extends ShellCommandClassificationResolver implements PaginatorResolver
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
        $query = $this->readQuery(ShellCommandClassification::query());

        return $this->readFrom($query);
    }
}
