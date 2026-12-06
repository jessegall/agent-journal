<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\Generated\MemoryResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MemoryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Memory>
 *
 * @method static ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>> ownedForUpdate()
 */
class MemoryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MemoryResolverMakers<T>
     */
    use MemoryResolverMakers;

    /**
     * The calling actor's memories, locked for a change to each.
     *
     * @return ScopedRecords<Memory, MemoryResolver<Memory> & RecordResolver<Memory>, MemoryResolver<Option<Memory>> & OptionResolver<Memory>, MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>, MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>>
     */
    protected static function scopeOwnedForUpdate(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query);
    }
}
