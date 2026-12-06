<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Resolvers\Generated\PhaseCheckResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PhaseCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PhaseCheckResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<PhaseCheck>
 *
 * @method static ScopedRecords<PhaseCheck, PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>, PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>, PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>, PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>> ofReceipt(Phase $phase, string $receiptId)
 */
class PhaseCheckResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PhaseCheckResolverMakers<T>
     */
    use PhaseCheckResolverMakers;

    /**
     * The phase's check recorded from this receipt.
     *
     * @return ScopedRecords<PhaseCheck, PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>, PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>, PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>, PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>>
     */
    protected static function scopeOfReceipt(Phase $phase, string $receiptId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhase($phase)->ofReceipt($receiptId));
    }
}
