<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @phpstan-require-implements SubjectResolver<M>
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
     * @return ScopedRecordSelection<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public static function withScope(callable|RecordScope $scope): ScopedRecordSelection
    {
        return new ScopedRecordSelection(static::class, $scope);
    }

    /**
     * This subject's record with this id, as scoped records refused as missing by that id; the answer comes from one(), optional() or many(), each
     * after locked() when the read must lock.
     *
     * @return ScopedRecordSelection<M, RecordResult, OptionResult, CollectionResult, PaginatorResult>
     */
    public static function ofId(string $id): ScopedRecordSelection
    {
        $missing = static::missing($id);

        return static::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))->refusing($missing);
    }
}
