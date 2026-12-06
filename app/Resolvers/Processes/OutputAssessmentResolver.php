<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputAssessment;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\OutputAssessmentResolverMakers;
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
 * The OutputAssessment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in OutputAssessmentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<OutputAssessment>
 *
 * @method static OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment> oneById(string $id)
 * @method static OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment> optionalById(string $id)
 * @method static OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment> manyById(string ...$ids)
 * @method static OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<OutputAssessment, OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>, OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>, OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>, OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>> latestFor(SegmentRun $segment)
 */
class OutputAssessmentResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use OutputAssessmentResolverMakers<T>
     */
    use OutputAssessmentResolverMakers;

    /**
     * The newest assessment of that segment's output; none before its first.
     *
     * @return ScopedRecordSelection<OutputAssessment, OutputAssessmentResolver<OutputAssessment> & RecordResolver<OutputAssessment>, OutputAssessmentResolver<Option<OutputAssessment>> & OptionResolver<OutputAssessment>, OutputAssessmentResolver<Collection<int, OutputAssessment>> & CollectionResolver<OutputAssessment>, OutputAssessmentResolver<LengthAwarePaginator<int, OutputAssessment>> & PaginatorResolver<OutputAssessment>>
     */
    protected static function scopeLatestFor(SegmentRun $segment): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegment($segment));
    }
}
