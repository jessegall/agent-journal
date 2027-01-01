<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveVisitorComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Support\LinkSharer;

#[Handles(RemoveVisitorCommentCommand::class)]
final readonly class RemoveVisitorCommentHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer) {}

    /**
     * Deletes it; one that is gone already stays gone.
     *
     * @param  RemoveVisitorCommentCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     */
    public function handle(RemoveVisitorCommentCommand $command, Actor $actor, Artifact $artifact): void
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        foreach (ArtifactVisitorComment::query()->forArtifact($artifact->id)->whereKey($command->commentId)->option() as $comment) {
            $comment->remove($artifact);
        }
    }
}
