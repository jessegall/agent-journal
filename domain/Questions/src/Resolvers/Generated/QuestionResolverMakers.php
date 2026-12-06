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
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of QuestionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Question>
 *
 * @phpstan-type QuestionRecordResult QuestionResolver<Question>&RecordResolver<Question>
 * @phpstan-type QuestionOptionResult QuestionResolver<Option<Question>>&OptionResolver<Question>
 * @phpstan-type QuestionCollectionResult QuestionResolver<Collection<int, Question>>&CollectionResolver<Question>
 * @phpstan-type QuestionPaginatorResult QuestionResolver<LengthAwarePaginator<int, Question>>&PaginatorResolver<Question>
 */
trait QuestionResolverMakers
{
    /**
     * @use ResolvesRecords<Question, QuestionRecordResult, QuestionOptionResult, QuestionCollectionResult, QuestionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return QuestionResolver<Question> & RecordResolver<Question>
     */
    protected static function scopeOneById(string $id): QuestionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return QuestionResolver<Option<Question>> & OptionResolver<Question>
     */
    protected static function scopeOptionalById(string $id): QuestionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return QuestionResolver<Collection<int, Question>> & CollectionResolver<Question>
     */
    protected static function scopeManyById(string ...$ids): QuestionResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): QuestionResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Question>): mixed) | RecordScope<Question>  $scope
     * @return QuestionResolver<Question> & RecordResolver<Question>
     */
    public static function oneInScope(callable|RecordScope $scope): QuestionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Question>): mixed) | RecordScope<Question>  $scope
     * @return QuestionResolver<Option<Question>> & OptionResolver<Question>
     */
    public static function optionalInScope(callable|RecordScope $scope): QuestionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Question>): mixed) | RecordScope<Question>  $scope
     * @return QuestionResolver<Collection<int, Question>> & CollectionResolver<Question>
     */
    public static function manyInScope(callable|RecordScope $scope): QuestionResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Question>): mixed) | RecordScope<Question>  $scope
     * @return QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): QuestionResolver&PaginatorResolver {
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
     * A resolver of Question records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Question>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Question>
     */
    public static function modelClass(): string
    {
        return Question::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Question::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Question::class);
    }

    /**
     * @param  Closure(JournalBuilder<Question>): Question  $read
     * @return QuestionResolver<Question>&RecordResolver<Question>
     */
    protected static function makeRecord(Closure $read): QuestionResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends QuestionResolver<Question>
             *
             * @implements RecordResolver<Question>
             */
            class extends QuestionResolver implements RecordResolver
            {
                final public function resolve(): Question
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Question>): Option<Question>  $read
     * @return QuestionResolver<Option<Question>>&OptionResolver<Question>
     */
    protected static function makeOption(Closure $read): QuestionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends QuestionResolver<Option<Question>>
             *
             * @implements OptionResolver<Question>
             */
            class extends QuestionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Question>): Collection<int, Question>  $read
     * @return QuestionResolver<Collection<int, Question>>&CollectionResolver<Question>
     */
    protected static function makeCollection(Closure $read): QuestionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends QuestionResolver<Collection<int, Question>>
             *
             * @implements CollectionResolver<Question>
             */
            class extends QuestionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Question>): LengthAwarePaginator<int, Question>  $read
     * @return QuestionResolver<LengthAwarePaginator<int, Question>>&PaginatorResolver<Question>
     */
    protected static function makePaginator(Closure $read): QuestionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends QuestionResolver<LengthAwarePaginator<int, Question>>
             *
             * @implements PaginatorResolver<Question>
             */
            class extends QuestionResolver implements PaginatorResolver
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
        $query = $this->readQuery(Question::query());

        return $this->readFrom($query);
    }
}
