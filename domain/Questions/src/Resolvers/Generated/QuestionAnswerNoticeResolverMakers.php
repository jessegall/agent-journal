<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Generated;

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
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of QuestionAnswerNoticeResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<QuestionAnswerNotice>
 *
 * @phpstan-type QuestionAnswerNoticeRecordResult QuestionAnswerNoticeResolver<QuestionAnswerNotice>&RecordResolver<QuestionAnswerNotice>
 * @phpstan-type QuestionAnswerNoticeOptionResult QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>>&OptionResolver<QuestionAnswerNotice>
 * @phpstan-type QuestionAnswerNoticeCollectionResult QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>>&CollectionResolver<QuestionAnswerNotice>
 * @phpstan-type QuestionAnswerNoticePaginatorResult QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>>&PaginatorResolver<QuestionAnswerNotice>
 */
trait QuestionAnswerNoticeResolverMakers
{
    /**
     * @use ResolvesRecords<QuestionAnswerNotice, QuestionAnswerNoticeRecordResult, QuestionAnswerNoticeOptionResult, QuestionAnswerNoticeCollectionResult, QuestionAnswerNoticePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>
     */
    protected static function scopeOneById(string $id): QuestionAnswerNoticeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>
     */
    protected static function scopeOptionalById(string $id): QuestionAnswerNoticeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>
     */
    protected static function scopeManyById(string ...$ids): QuestionAnswerNoticeResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): QuestionAnswerNoticeResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<QuestionAnswerNotice>): mixed) | RecordScope<QuestionAnswerNotice>  $scope
     * @return QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>
     */
    public static function oneInScope(callable|RecordScope $scope): QuestionAnswerNoticeResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<QuestionAnswerNotice>): mixed) | RecordScope<QuestionAnswerNotice>  $scope
     * @return QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>
     */
    public static function optionalInScope(callable|RecordScope $scope): QuestionAnswerNoticeResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<QuestionAnswerNotice>): mixed) | RecordScope<QuestionAnswerNotice>  $scope
     * @return QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>
     */
    public static function manyInScope(callable|RecordScope $scope): QuestionAnswerNoticeResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<QuestionAnswerNotice>): mixed) | RecordScope<QuestionAnswerNotice>  $scope
     * @return QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): QuestionAnswerNoticeResolver&PaginatorResolver {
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
     * A resolver of QuestionAnswerNotice records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<QuestionAnswerNotice>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<QuestionAnswerNotice>
     */
    public static function modelClass(): string
    {
        return QuestionAnswerNotice::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(QuestionAnswerNotice::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(QuestionAnswerNotice::class);
    }

    /**
     * @param  Closure(JournalBuilder<QuestionAnswerNotice>): QuestionAnswerNotice  $read
     * @return QuestionAnswerNoticeResolver<QuestionAnswerNotice>&RecordResolver<QuestionAnswerNotice>
     */
    protected static function makeRecord(Closure $read): QuestionAnswerNoticeResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends QuestionAnswerNoticeResolver<QuestionAnswerNotice>
             *
             * @implements RecordResolver<QuestionAnswerNotice>
             */
            class extends QuestionAnswerNoticeResolver implements RecordResolver
            {
                final public function resolve(): QuestionAnswerNotice
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<QuestionAnswerNotice>): Option<QuestionAnswerNotice>  $read
     * @return QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>>&OptionResolver<QuestionAnswerNotice>
     */
    protected static function makeOption(Closure $read): QuestionAnswerNoticeResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>>
             *
             * @implements OptionResolver<QuestionAnswerNotice>
             */
            class extends QuestionAnswerNoticeResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<QuestionAnswerNotice>): Collection<int, QuestionAnswerNotice>  $read
     * @return QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>>&CollectionResolver<QuestionAnswerNotice>
     */
    protected static function makeCollection(Closure $read): QuestionAnswerNoticeResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>>
             *
             * @implements CollectionResolver<QuestionAnswerNotice>
             */
            class extends QuestionAnswerNoticeResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<QuestionAnswerNotice>): LengthAwarePaginator<int, QuestionAnswerNotice>  $read
     * @return QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>>&PaginatorResolver<QuestionAnswerNotice>
     */
    protected static function makePaginator(Closure $read): QuestionAnswerNoticeResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>>
             *
             * @implements PaginatorResolver<QuestionAnswerNotice>
             */
            class extends QuestionAnswerNoticeResolver implements PaginatorResolver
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
        $query = $this->readQuery(QuestionAnswerNotice::query());

        return $this->readFrom($query);
    }
}
