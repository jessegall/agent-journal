<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputAssessment;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\OutputAssessmentResolverMakers;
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
 * The OutputAssessment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in OutputAssessmentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<OutputAssessment>
 *
 * @method static ScopedRecords<OutputAssessment, OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>, OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>, OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>, OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>> latestOf(SegmentRun $segment)
 */
class OutputAssessmentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use OutputAssessmentResolverMakers<T>
     */
    use OutputAssessmentResolverMakers;

    /**
     * The newest assessment of that segment's output; none before its first.
     *
     * @return ScopedRecords<OutputAssessment, OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>, OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>, OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>, OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>>
     */
    protected static function scopeLatestOf(SegmentRun $segment): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegment($segment));
    }
}
