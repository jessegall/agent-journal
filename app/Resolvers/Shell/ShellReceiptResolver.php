<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\ShellReceiptResolverMakers;
use App\Shell\Models\ShellReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShellReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShellReceipt>
 *
 * @method static ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>> pastRetention(CarbonImmutable $now, int $batch)
 */
class ShellReceiptResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShellReceiptResolverMakers<T>
     */
    use ShellReceiptResolverMakers;

    /**
     * The next receipts past their retention, at most the batch given, locked for a change.
     *
     * @return ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>>
     */
    protected static function scopePastRetention(CarbonImmutable $now, int $batch): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->pastRetention($now)->oldestFirst()->limit($batch));
    }
}
