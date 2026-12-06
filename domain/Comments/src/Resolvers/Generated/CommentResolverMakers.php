<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Generated;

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
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of CommentResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Comment>
 *
 * @phpstan-type CommentRecordResult CommentResolver<Comment>&RecordResolver<Comment>
 * @phpstan-type CommentOptionResult CommentResolver<Option<Comment>>&OptionResolver<Comment>
 * @phpstan-type CommentCollectionResult CommentResolver<Collection<int, Comment>>&CollectionResolver<Comment>
 * @phpstan-type CommentPaginatorResult CommentResolver<LengthAwarePaginator<int, Comment>>&PaginatorResolver<Comment>
 */
trait CommentResolverMakers
{
    /**
     * @use ResolvesRecords<Comment, CommentRecordResult, CommentOptionResult, CommentCollectionResult, CommentPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return CommentResolver<Comment> & RecordResolver<Comment>
     */
    protected static function scopeOneById(string $id): CommentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return CommentResolver<Option<Comment>> & OptionResolver<Comment>
     */
    protected static function scopeOptionalById(string $id): CommentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>
     */
    protected static function scopeManyById(string ...$ids): CommentResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): CommentResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Comment>): mixed) | RecordScope<Comment>  $scope
     * @return CommentResolver<Comment> & RecordResolver<Comment>
     */
    public static function oneInScope(callable|RecordScope $scope): CommentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Comment>): mixed) | RecordScope<Comment>  $scope
     * @return CommentResolver<Option<Comment>> & OptionResolver<Comment>
     */
    public static function optionalInScope(callable|RecordScope $scope): CommentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Comment>): mixed) | RecordScope<Comment>  $scope
     * @return CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>
     */
    public static function manyInScope(callable|RecordScope $scope): CommentResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Comment>): mixed) | RecordScope<Comment>  $scope
     * @return CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): CommentResolver&PaginatorResolver {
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
     * A resolver of Comment records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Comment>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Comment>
     */
    public static function modelClass(): string
    {
        return Comment::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Comment::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Comment::class);
    }

    /**
     * @param  Closure(JournalBuilder<Comment>): Comment  $read
     * @return CommentResolver<Comment>&RecordResolver<Comment>
     */
    protected static function makeRecord(Closure $read): CommentResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends CommentResolver<Comment>
             *
             * @implements RecordResolver<Comment>
             */
            class extends CommentResolver implements RecordResolver
            {
                final public function resolve(): Comment
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Comment>): Option<Comment>  $read
     * @return CommentResolver<Option<Comment>>&OptionResolver<Comment>
     */
    protected static function makeOption(Closure $read): CommentResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends CommentResolver<Option<Comment>>
             *
             * @implements OptionResolver<Comment>
             */
            class extends CommentResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Comment>): Collection<int, Comment>  $read
     * @return CommentResolver<Collection<int, Comment>>&CollectionResolver<Comment>
     */
    protected static function makeCollection(Closure $read): CommentResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends CommentResolver<Collection<int, Comment>>
             *
             * @implements CollectionResolver<Comment>
             */
            class extends CommentResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Comment>): LengthAwarePaginator<int, Comment>  $read
     * @return CommentResolver<LengthAwarePaginator<int, Comment>>&PaginatorResolver<Comment>
     */
    protected static function makePaginator(Closure $read): CommentResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends CommentResolver<LengthAwarePaginator<int, Comment>>
             *
             * @implements PaginatorResolver<Comment>
             */
            class extends CommentResolver implements PaginatorResolver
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
        $query = $this->readQuery(Comment::query());

        return $this->readFrom($query);
    }
}
