<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\ShellRequestResolverMakers;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShellRequestResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShellRequest>
 *
 * @method static ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> forChange(string $id)
 * @method static ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> openOfOperation(string $operation)
 * @method static ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> openFor(ActorReference $actor, string $operation, string $bindingDigest)
 */
class ShellRequestResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShellRequestResolverMakers<T>
     */
    use ShellRequestResolverMakers;

    /**
     * The ShellRequest records named forChange.
     *
     * @return ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeForChange(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('project')->whereKey($id));
    }

    /**
     * The caller's open request of the operation, such as the one a run without a reader opened, if there is one.
     *
     * @return ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeOpenOfOperation(string $operation): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOperation($operation)->stillOpen()->newestFirst());
    }

    /**
     * The actor's request for this operation and binding that is still open.
     *
     * @return ScopedRecords<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeOpenFor(
        ActorReference $actor,
        string $operation,
        string $bindingDigest,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->byActor($actor)
            ->forOperation($operation, $bindingDigest)
            ->stillOpen());
    }
}
