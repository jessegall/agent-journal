<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<PhaseCheck>
 *
 * @method static PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck> oneById(string $id)
 * @method static PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck> optionalById(string $id)
 * @method static PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck> manyById(string ...$ids)
 * @method static PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<PhaseCheck, PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>, PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>, PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>, PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>> forReceipt(Phase $phase, string $receiptId)
 */
class PhaseCheckResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use PhaseCheckResolverMakers<T>
     */
    use PhaseCheckResolverMakers;

    /**
     * The phase's check recorded from this receipt.
     *
     * @return ScopedRecordSelection<PhaseCheck, PhaseCheckResolver<PhaseCheck> & RecordResolver<PhaseCheck>, PhaseCheckResolver<Option<PhaseCheck>> & OptionResolver<PhaseCheck>, PhaseCheckResolver<Collection<int, PhaseCheck>> & CollectionResolver<PhaseCheck>, PhaseCheckResolver<LengthAwarePaginator<int, PhaseCheck>> & PaginatorResolver<PhaseCheck>>
     */
    protected static function scopeForReceipt(Phase $phase, string $receiptId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhase($phase)->ofReceipt($receiptId));
    }
}
