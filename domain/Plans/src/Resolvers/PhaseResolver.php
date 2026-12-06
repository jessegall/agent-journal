<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\Generated\PhaseResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PhaseResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Phase>
 *
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> numberedInPlanId(string $planId, int $number)
 */
class PhaseResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PhaseResolverMakers<T>
     */
    use PhaseResolverMakers;

    /**
     * The phase with this number in the plan, counted within the plan; none is refused as unavailable.
     *
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeNumberedInPlanId(string $planId, int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlan($planId)
            ->numbered($number))
            ->refusing(RecordUnavailable::numbered('phase', $number));
    }
}
