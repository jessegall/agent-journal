<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnReport;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordCommentPoster;
use Generator;

final readonly class CommentOnReportHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordCommentPoster $comments,

    ) {}

    public function handle(CommentOnReportCommand $command): Generator
    {
        $reference = RecordReference::idOrNumber($command->reportId);
        $id = $this->id($reference);
        $comment = $this->comments->commentOn(
            new RecordIdentity(Report::linkType(), $id),
            $command->body,
            CommentOnReportCommand::class,
        );

        $posted = yield from $this->childResult($comment);

        return $posted->id;
    }

    private function id(int|string $reference): string
    {
        if (! $this->isReferenceInteger($reference)) {
            return $reference;
        }

        return $this->report->published($reference)->resolve()->id;
    }

    /** @phpstan-assert-if-true int $reference */
    private function isReferenceInteger(int|string $reference): bool
    {
        return is_int($reference);
    }
}
