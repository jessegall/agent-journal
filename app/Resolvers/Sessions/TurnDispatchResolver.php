<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\TurnDispatchResolverMakers;
use App\Sessions\Models\TurnDispatch;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ReadLock;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TurnDispatchResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<TurnDispatch>
 *
 * @method static TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch> oneById(string $id)
 * @method static TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch> optionalById(string $id)
 * @method static TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch> manyById(string ...$ids)
 * @method static TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>> claimed(int $limit)
 * @method static ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>> nextDue()
 * @method static ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>> withIdHeldBy(string $id, string $claim)
 */
class TurnDispatchResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TurnDispatchResolverMakers<T>
     */
    use TurnDispatchResolverMakers;

    /**
     * The dispatches a claim still holds, locked, at most the most a dispatcher holds at once.
     *
     * @return ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>>
     */
    protected static function scopeClaimed(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->claimed()->limit($limit));
    }

    /**
     * The dispatch due longest, locked for its claim; one another dispatcher holds locked is passed over.
     *
     * @return ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>>
     */
    protected static function scopeNextDue(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->due()->oldestDueFirst()->locked(ReadLock::SkipLocked));
    }

    /**
     * The dispatch while this claim still holds it, locked; none once another claim took it or it was settled.
     *
     * @return ScopedRecords<TurnDispatch, TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>, TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>, TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>, TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>>
     */
    protected static function scopeWithIdHeldBy(string $id, string $claim): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->heldBy($claim));
    }
}
