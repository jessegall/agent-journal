<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\Scopes\ResultReceiptResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class ResultReceiptResolver extends ModelResolver
{
    use ResultReceiptResolverScopes;

    /**
     * @return class-string<ResultReceipt>
     */
    public static function modelClass(): string
    {
        return ResultReceipt::class;
    }

    /**
     * The ResultReceipt of the id; a missing one is refused by name.
     *
     * @return ResultReceiptResolver<ResultReceipt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ResultReceipt of the id, or none.
     *
     * @return ResultReceiptResolver<Option<ResultReceipt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ResultReceipt of the ids, in key order; a missing one is refused by name.
     *
     * @return ResultReceiptResolver<Collection<int, ResultReceipt>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The receipt when it is still the current one.
     *
     * @return ScopedRecordSelection<ResultReceipt>
     */
    public static function current(string $receiptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->whereKey($receiptId));
    }

    /**
     * The segment's current receipt.
     *
     * @return ScopedRecordSelection<ResultReceipt>
     */
    public static function currentForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofSegmentRun($runId));
    }
}
