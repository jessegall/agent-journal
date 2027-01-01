<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\MarkVisitorCommentsNoticed;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactVisitorComment;

#[Handles(MarkVisitorCommentsNoticedCommand::class)]
final readonly class MarkVisitorCommentsNoticedHandler extends CommandHandler
{
    /**
     * Marks every comment on the artifact that nobody was told of.
     *
     * @param  MarkVisitorCommentsNoticedCommand  $command
     * @param  Artifact  $artifact
     */
    public function handle(MarkVisitorCommentsNoticedCommand $command, Artifact $artifact): void
    {
        $unnoticed = ArtifactVisitorComment::query()->forArtifact($artifact->id)->unnoticed()->option();

        foreach ($unnoticed as $comment) {
            $comment->markNoticedWithTheRest($artifact);

            foreach (ArtifactLink::findById($artifact->id) as $link) {
                $link->noticeVisitors($artifact);
            }
        }
    }
}
