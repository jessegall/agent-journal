<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Every default method of a subject at once: one, optional, many and page, each by id and in a scope.
 *
 * @template M of Model
 * @template RecordResult of ModelResolver<M>&RecordResolver<M>
 * @template OptionResult of ModelResolver<Option<M>>&OptionResolver<M>
 * @template CollectionResult of ModelResolver<Collection<int, M>>&CollectionResolver<M>
 * @template PaginatorResult of ModelResolver<LengthAwarePaginator<int, M>>&PaginatorResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesManyById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesManyInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesRecords
{
    /**
     * @use ResolvesManyById<M>
     */
    use ResolvesManyById;

    /**
     * @use ResolvesManyInScope<M>
     */
    use ResolvesManyInScope;

    /**
     * @use ResolvesOneById<M>
     */
    use ResolvesOneById;

    /**
     * @use ResolvesOneInScope<M>
     */
    use ResolvesOneInScope;

    /**
     * @use ResolvesOptionalById<M>
     */
    use ResolvesOptionalById;

    /**
     * @use ResolvesOptionalInScope<M>
     */
    use ResolvesOptionalInScope;

    /**
     * @use ResolvesPageById<M>
     */
    use ResolvesPageById;

    /**
     * @use ResolvesPageInScope<M>
     */
    use ResolvesPageInScope;

    /**
     * This subject's records picked out by a scope, such as fn (JournalBuilder $query) => $query->byName($name) or a
     * RecordScope; the answer comes from one(), optional(), many() or page(), each after locked() when the read must lock.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return ScopedRecords<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public static function withScope(callable|RecordScope $scope): ScopedRecords
    {
        return new ScopedRecords(static::class, $scope);
    }

    /**
     * This subject's record with this id, as scoped records refused as missing by that id; the answer comes from one(), optional() or many(), each
     * after locked() when the read must lock.
     *
     * @return ScopedRecords<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public static function ofId(string $id): ScopedRecords
    {
        $missing = static::missing($id);

        return static::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))->refusing($missing);
    }
}
