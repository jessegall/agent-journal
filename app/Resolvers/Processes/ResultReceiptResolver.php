<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ResultReceipt;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\ResultReceiptResolverMakers;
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
 * The ResultReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ResultReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ResultReceipt>
 *
 * @method static ScopedRecords<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>> current(string $receiptId)
 * @method static ScopedRecords<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>> currentOfSegment(string $segmentRunId)
 */
class ResultReceiptResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResultReceiptResolverMakers<T>
     */
    use ResultReceiptResolverMakers;

    /**
     * The receipt when it is still the current one.
     *
     * @return ScopedRecords<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>>
     */
    protected static function scopeCurrent(string $receiptId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->whereKey($receiptId));
    }

    /**
     * The segment's current receipt.
     *
     * @return ScopedRecords<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>>
     */
    protected static function scopeCurrentOfSegment(string $segmentRunId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofSegmentRun($segmentRunId));
    }
}
