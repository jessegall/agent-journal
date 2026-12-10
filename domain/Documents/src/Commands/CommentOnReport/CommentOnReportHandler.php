<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnReport;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Resolvers\Scopes\ReportReferenceScope;
use Domain\Documents\Support\RecordCommentPoster;
use Generator;

final readonly class CommentOnReportHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new ReportReferenceScope('reportId'), ReportResolver::SHARED_PUBLISHED)]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordCommentPoster $comments,

    ) {}

    public function handle(CommentOnReportCommand $command): Generator
    {
        $report = $this->report->resolve();

        $comment = $this->comments->commentOn(
            new RecordIdentity(Report::linkType(), $report->id),
            $command->body,
            CommentOnReportCommand::class,
        );

        $posted = yield from $this->childResult($comment);

        return $posted->id;
    }
}
