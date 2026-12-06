<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Generated;

use App\Accounts\Models\SignInAttempt;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Accounts\SignInAttemptResolver;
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
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of SignInAttemptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SignInAttempt>
 *
 * @phpstan-type SignInAttemptRecordResult SignInAttemptResolver<SignInAttempt>&RecordResolver<SignInAttempt>
 * @phpstan-type SignInAttemptOptionResult SignInAttemptResolver<Option<SignInAttempt>>&OptionResolver<SignInAttempt>
 * @phpstan-type SignInAttemptCollectionResult SignInAttemptResolver<Collection<int, SignInAttempt>>&CollectionResolver<SignInAttempt>
 * @phpstan-type SignInAttemptPaginatorResult SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>>&PaginatorResolver<SignInAttempt>
 */
trait SignInAttemptResolverMakers
{
    /**
     * @use ResolvesRecords<SignInAttempt, SignInAttemptRecordResult, SignInAttemptOptionResult, SignInAttemptCollectionResult, SignInAttemptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>
     */
    protected static function scopeOneById(string $id): SignInAttemptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>
     */
    protected static function scopeOptionalById(string $id): SignInAttemptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>
     */
    protected static function scopeManyById(string ...$ids): SignInAttemptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SignInAttemptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SignInAttempt>): mixed) | RecordScope<SignInAttempt>  $scope
     * @return SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>
     */
    public static function oneInScope(callable|RecordScope $scope): SignInAttemptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SignInAttempt>): mixed) | RecordScope<SignInAttempt>  $scope
     * @return SignInAttemptResolver<Option<SignInAttempt>> & OptionResolver<SignInAttempt>
     */
    public static function optionalInScope(callable|RecordScope $scope): SignInAttemptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SignInAttempt>): mixed) | RecordScope<SignInAttempt>  $scope
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>> & CollectionResolver<SignInAttempt>
     */
    public static function manyInScope(callable|RecordScope $scope): SignInAttemptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SignInAttempt>): mixed) | RecordScope<SignInAttempt>  $scope
     * @return SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>> & PaginatorResolver<SignInAttempt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SignInAttemptResolver&PaginatorResolver {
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
     * A resolver of SignInAttempt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SignInAttempt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SignInAttempt>
     */
    public static function modelClass(): string
    {
        return SignInAttempt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SignInAttempt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SignInAttempt::class);
    }

    /**
     * @param  Closure(JournalBuilder<SignInAttempt>): SignInAttempt  $read
     * @return SignInAttemptResolver<SignInAttempt>&RecordResolver<SignInAttempt>
     */
    protected static function makeRecord(Closure $read): SignInAttemptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SignInAttemptResolver<SignInAttempt>
             *
             * @implements RecordResolver<SignInAttempt>
             */
            class extends SignInAttemptResolver implements RecordResolver
            {
                final public function resolve(): SignInAttempt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SignInAttempt>): Option<SignInAttempt>  $read
     * @return SignInAttemptResolver<Option<SignInAttempt>>&OptionResolver<SignInAttempt>
     */
    protected static function makeOption(Closure $read): SignInAttemptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SignInAttemptResolver<Option<SignInAttempt>>
             *
             * @implements OptionResolver<SignInAttempt>
             */
            class extends SignInAttemptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SignInAttempt>): Collection<int, SignInAttempt>  $read
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>>&CollectionResolver<SignInAttempt>
     */
    protected static function makeCollection(Closure $read): SignInAttemptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SignInAttemptResolver<Collection<int, SignInAttempt>>
             *
             * @implements CollectionResolver<SignInAttempt>
             */
            class extends SignInAttemptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SignInAttempt>): LengthAwarePaginator<int, SignInAttempt>  $read
     * @return SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>>&PaginatorResolver<SignInAttempt>
     */
    protected static function makePaginator(Closure $read): SignInAttemptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SignInAttemptResolver<LengthAwarePaginator<int, SignInAttempt>>
             *
             * @implements PaginatorResolver<SignInAttempt>
             */
            class extends SignInAttemptResolver implements PaginatorResolver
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
        $query = $this->readQuery(SignInAttempt::query());

        return $this->readFrom($query);
    }
}
