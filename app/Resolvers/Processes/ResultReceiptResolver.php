<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ResultReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ResultReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ResultReceipt>
 *
 * @method ResultReceiptResolver one(string $id)
 * @method ResultReceiptResolver option(string $id)
 * @method ResultReceiptResolver collection(string ...$ids)
 * @method ResultReceiptResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection current(string $receiptId)
 * @method ScopedRecordSelection currentForSegment(string $runId)
 */
class ResultReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<ResultReceipt>
     */
    public static function modelClass(): string
    {
        return ResultReceipt::class;
    }

    /**
     * The receipt when it is still the current one.
     *
     * @return ScopedRecordSelection<ResultReceipt>
     */
    protected static function scopeCurrent(string $receiptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->whereKey($receiptId));
    }

    /**
     * The segment's current receipt.
     *
     * @return ScopedRecordSelection<ResultReceipt>
     */
    protected static function scopeCurrentForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofSegmentRun($runId));
    }
}
