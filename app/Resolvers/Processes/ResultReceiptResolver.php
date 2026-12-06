<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ResultReceipt;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Processes\Generated\ResultReceiptResolverMakers;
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
 * The ResultReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ResultReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ResultReceipt>
 *
 * @method ResultReceiptResolver oneById(string $id)
 * @method ResultReceiptResolver optionalById(string $id)
 * @method ResultReceiptResolver manyById(string ...$ids)
 * @method ResultReceiptResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection current(string $receiptId)
 * @method ScopedRecordSelection currentForSegment(string $runId)
 */
class ResultReceiptResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ResultReceiptResolverMakers<T>
     */
    use ResultReceiptResolverMakers;

    /**
     * The receipt when it is still the current one.
     *
     * @return ScopedRecordSelection<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>>
     */
    protected static function scopeCurrent(string $receiptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->whereKey($receiptId));
    }

    /**
     * The segment's current receipt.
     *
     * @return ScopedRecordSelection<ResultReceipt, ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>, ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>, ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>, ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>>
     */
    protected static function scopeCurrentForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofSegmentRun($runId));
    }
}
