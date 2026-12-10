<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Domain\Documents\Http\Resolvers\ReportViewsResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What a report's comments are drawn with: the record and read state they are about. It reads no comment.
 *
 * @extends PageDataResolver<RecordCommentsSectionData>
 */
#[Scoped]
final class ReportCommentContextDataResolver extends PageDataResolver
{
    /**
     * A report is never revised, so its comments are all on its one version.
     */
    private const string REPORT_VERSION = '1';

    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportViewsResolver $reads,
    ) {}

    protected function resolveValue(): RecordCommentsSectionData
    {
        $target = "report {$this->request->targetNumber()}";

        return RecordCommentsSectionData::ofVersion($target, $this->reads->resolve(), self::REPORT_VERSION);
    }
}
