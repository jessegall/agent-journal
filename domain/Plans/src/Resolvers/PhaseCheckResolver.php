<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PhaseCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PhaseCheck>
 *
 * @method PhaseCheckResolver one(string $id)
 * @method PhaseCheckResolver option(string $id)
 * @method PhaseCheckResolver collection(string ...$ids)
 * @method PhaseCheckResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forReceipt(Phase $phase, string $receiptId)
 */
class PhaseCheckResolver extends ModelResolver
{
    /**
     * @return class-string<PhaseCheck>
     */
    public static function modelClass(): string
    {
        return PhaseCheck::class;
    }

    /**
     * The phase's check recorded from this receipt.
     *
     * @return ScopedRecordSelection<PhaseCheck>
     */
    protected static function scopeForReceipt(Phase $phase, string $receiptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhase($phase)->ofReceipt($receiptId));
    }
}
