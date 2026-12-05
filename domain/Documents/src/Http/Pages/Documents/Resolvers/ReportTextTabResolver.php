<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Http\Pages\Documents\Data\ReportTextTabData;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Domain\Documents\Http\Resolvers\ReportReadsResolver;

/**
 * A report's Text tab: whether it is shared publicly, and its comments.
 *
 * @extends Resolver<ReportTextTabData>
 */
final class ReportTextTabResolver extends Resolver
{
    /**
     * A report is never revised, so its comments are all on its one version.
     */
    private const string REPORT_VERSION = '1';

    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly RecordPageRequest $page,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
        private readonly ShareStatusQuery $shares,
        private readonly ReportReadsResolver $reads,
    ) {}

    public function resolve(): ReportTextTabData
    {
        $number = $this->request->targetNumber();
        $reference = RecordReference::of('report', $number);
        $identity = $this->records->identify($reference);

        $list = $this->comments->list($identity, $this->page->commentsPage());
        $target = "report {$number}";
        $reads = $this->reads->resolve();
        $comments = RecordCommentsSectionData::ofVersion($list, $target, $reads, self::REPORT_VERSION);

        return new ReportTextTabData($this->shares->isPubliclyShared($identity), $comments);
    }
}
