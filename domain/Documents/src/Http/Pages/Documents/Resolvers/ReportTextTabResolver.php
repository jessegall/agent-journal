<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Http\Pages\Documents\Data\ReportTextTabData;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Domain\Documents\Support\RecordPageQuery;

/**
 * A report's Text tab: whether it is shared publicly, and its comments.
 *
 * @extends Resolver<ReportTextTabData>
 */
final class ReportTextTabResolver extends Resolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly RecordPageRequest $page,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
        private readonly ShareStatusQuery $shares,
        private readonly RecordPageQuery $reads,
    ) {}

    public function resolve(): ReportTextTabData
    {
        $number = $this->request->targetNumber();
        $reference = RecordReference::of('report', $number);
        $identity = $this->records->identify($reference);

        $comments = RecordCommentsPartData::from([
            'comments' => $this->comments->list($identity, $this->page->commentsPage()),
            'target' => "report {$number}",
            'reads' => $this->reads->of($identity),
            'version' => '1',
        ]);

        return new ReportTextTabData($this->shares->isPubliclyShared($identity), $comments);
    }
}
