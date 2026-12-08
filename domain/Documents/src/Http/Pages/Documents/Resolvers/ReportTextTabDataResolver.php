<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Contracts\RecordRepository;
use App\Support\RecordReference;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Http\Pages\Documents\Data\ReportTextTabData;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Domain\Documents\Http\Resolvers\ReportReadsResolver;
use Domain\Documents\Http\Sharing\ShareStatusQuery;
use Illuminate\Container\Attributes\Scoped;

/**
 * A report's Text tab: whether it is shared publicly, and the details its comments are drawn with.
 *
 * @extends PageDataResolver<ReportTextTabData>
 */
#[Scoped]
final class ReportTextTabDataResolver extends PageDataResolver
{
    /**
     * A report is never revised, so its comments are all on its one version.
     */
    private const string REPORT_VERSION = '1';

    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly RecordRepository $records,
        private readonly ShareStatusQuery $shares,
        private readonly ReportReadsResolver $reads,
    ) {}

    protected function resolveValue(): ReportTextTabData
    {
        $number = $this->request->targetNumber();
        $reference = RecordReference::of('report', $number);
        $identity = $this->records->identify($reference);

        $target = "report {$number}";
        $reads = $this->reads->resolve();
        $comments = RecordCommentsSectionData::ofVersion($target, $reads, self::REPORT_VERSION);

        return new ReportTextTabData($this->shares->isPubliclyShared($identity), $comments);
    }
}
