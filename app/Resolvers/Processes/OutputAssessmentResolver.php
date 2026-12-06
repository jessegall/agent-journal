<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputAssessment;
use App\Processes\Models\SegmentRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The OutputAssessment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, OutputAssessment>
 *
 * @method OutputAssessmentResolver one(string $id)
 * @method OutputAssessmentResolver option(string $id)
 * @method OutputAssessmentResolver collection(string ...$ids)
 * @method OutputAssessmentResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection latestFor(SegmentRun $segment)
 */
class OutputAssessmentResolver extends ModelResolver
{
    /**
     * @return class-string<OutputAssessment>
     */
    public static function modelClass(): string
    {
        return OutputAssessment::class;
    }

    /**
     * The newest assessment of that segment's output; none before its first.
     *
     * @return ScopedRecordSelection<OutputAssessment>
     */
    protected static function scopeLatestFor(SegmentRun $segment): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegment($segment));
    }
}
