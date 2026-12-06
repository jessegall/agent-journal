<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnReport;

use App\Bus\Child;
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
    public function __construct(
        private RecordCommentPoster $comments,
        #[Resolver]
        private readonly ReportResolver $reportResolver,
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

        return (yield from Child::run($comment))->get();
    }

    private function id(int|string $reference): string
    {
        if (! is_int($reference)) {
            return $reference;
        }

        return $this->reportResolver->published($reference)->resolve()->id;
    }
}
