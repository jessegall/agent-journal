<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\ShellRequestResolverMakers;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ShellRequest>
 *
 * @method static ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest> oneById(string $id)
 * @method static ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest> optionalById(string $id)
 * @method static ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest> manyById(string ...$ids)
 * @method static ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> withIdAndProject(string $id)
 * @method static ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> openForOperation(string $operation)
 * @method static ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>> openFor(ActorReference $actor, string $operation, string $bindingDigest)
 */
class ShellRequestResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShellRequestResolverMakers<T>
     */
    use ShellRequestResolverMakers;

    /**
     * The ShellRequest records named forChange.
     *
     * @return ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeWithIdAndProject(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('project')->whereKey($id));
    }

    /**
     * The caller's open request of the operation, such as the one a run without a reader opened, if there is one.
     *
     * @return ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeOpenForOperation(string $operation): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOperation($operation)->stillOpen()->newestFirst());
    }

    /**
     * The actor's request for this operation and binding that is still open.
     *
     * @return ScopedRecordSelection<ShellRequest, ShellRequestResolver<ShellRequest> & RecordResolver<ShellRequest>, ShellRequestResolver<Option<ShellRequest>> & OptionResolver<ShellRequest>, ShellRequestResolver<Collection<int, ShellRequest>> & CollectionResolver<ShellRequest>, ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> & PaginatorResolver<ShellRequest>>
     */
    protected static function scopeOpenFor(
        ActorReference $actor,
        string $operation,
        string $bindingDigest,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->byActor($actor)
            ->forOperation($operation, $bindingDigest)
            ->stillOpen());
    }
}
