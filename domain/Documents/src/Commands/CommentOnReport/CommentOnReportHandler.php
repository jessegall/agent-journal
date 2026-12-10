<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnReport;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordCommentPoster;
use Generator;

/**
 * @deprecated
 */
final readonly class CommentOnReportHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordCommentPoster $comments,

    ) {}

    public function handle(CommentOnReportCommand $command): Generator
    {
        $report = $this->report->withReference(RecordReference::idOrNumber($command->reportId))->sharedPublished()->resolve();

        $comment = $this->comments->commentOn(
            new RecordIdentity(Report::linkType(), $report->id),
            $command->body,
            CommentOnReportCommand::class,
        );

        $posted = yield from $this->childResult($comment);

        return $posted->id;
    }
}
