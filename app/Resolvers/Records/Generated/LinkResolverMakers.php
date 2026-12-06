<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Records\Models\Link;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\LinkResolver;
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
 * The standard makers of LinkResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Link>
 *
 * @phpstan-type LinkRecordResult LinkResolver<Link>&RecordResolver<Link>
 * @phpstan-type LinkOptionResult LinkResolver<Option<Link>>&OptionResolver<Link>
 * @phpstan-type LinkCollectionResult LinkResolver<Collection<int, Link>>&CollectionResolver<Link>
 * @phpstan-type LinkPaginatorResult LinkResolver<LengthAwarePaginator<int, Link>>&PaginatorResolver<Link>
 */
trait LinkResolverMakers
{
    /**
     * @use ResolvesRecords<Link, LinkRecordResult, LinkOptionResult, LinkCollectionResult, LinkPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return LinkResolver<Link> & RecordResolver<Link>
     */
    protected static function scopeOneById(string $id): LinkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return LinkResolver<Option<Link>> & OptionResolver<Link>
     */
    protected static function scopeOptionalById(string $id): LinkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return LinkResolver<Collection<int, Link>> & CollectionResolver<Link>
     */
    protected static function scopeManyById(string ...$ids): LinkResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): LinkResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Link>): mixed) | RecordScope<Link>  $scope
     * @return LinkResolver<Link> & RecordResolver<Link>
     */
    public static function oneInScope(callable|RecordScope $scope): LinkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Link>): mixed) | RecordScope<Link>  $scope
     * @return LinkResolver<Option<Link>> & OptionResolver<Link>
     */
    public static function optionalInScope(callable|RecordScope $scope): LinkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Link>): mixed) | RecordScope<Link>  $scope
     * @return LinkResolver<Collection<int, Link>> & CollectionResolver<Link>
     */
    public static function manyInScope(callable|RecordScope $scope): LinkResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Link>): mixed) | RecordScope<Link>  $scope
     * @return LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): LinkResolver&PaginatorResolver {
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
     * A resolver of Link records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Link>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Link>
     */
    public static function modelClass(): string
    {
        return Link::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Link::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Link::class);
    }

    /**
     * @param  Closure(JournalBuilder<Link>): Link  $read
     * @return LinkResolver<Link>&RecordResolver<Link>
     */
    protected static function makeRecord(Closure $read): LinkResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends LinkResolver<Link>
             *
             * @implements RecordResolver<Link>
             */
            class extends LinkResolver implements RecordResolver
            {
                final public function resolve(): Link
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Link>): Option<Link>  $read
     * @return LinkResolver<Option<Link>>&OptionResolver<Link>
     */
    protected static function makeOption(Closure $read): LinkResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends LinkResolver<Option<Link>>
             *
             * @implements OptionResolver<Link>
             */
            class extends LinkResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Link>): Collection<int, Link>  $read
     * @return LinkResolver<Collection<int, Link>>&CollectionResolver<Link>
     */
    protected static function makeCollection(Closure $read): LinkResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends LinkResolver<Collection<int, Link>>
             *
             * @implements CollectionResolver<Link>
             */
            class extends LinkResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Link>): LengthAwarePaginator<int, Link>  $read
     * @return LinkResolver<LengthAwarePaginator<int, Link>>&PaginatorResolver<Link>
     */
    protected static function makePaginator(Closure $read): LinkResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends LinkResolver<LengthAwarePaginator<int, Link>>
             *
             * @implements PaginatorResolver<Link>
             */
            class extends LinkResolver implements PaginatorResolver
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
        $query = $this->readQuery(Link::query());

        return $this->readFrom($query);
    }
}
