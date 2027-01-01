<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveAllVisitorComments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Support\LinkSharer;

#[Handles(RemoveAllVisitorCommentsCommand::class)]
final readonly class RemoveAllVisitorCommentsHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer, private ArtifactPolicy $policy) {}

    /**
     * Deletes them; with none left nothing happens.
     *
     * @param  RemoveAllVisitorCommentsCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     */
    public function handle(RemoveAllVisitorCommentsCommand $command, Actor $actor, Artifact $artifact): void
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $this->policy->commentRemover($actor, $artifact)->getOrThrow(LinkRefused::commentsKept());

        foreach (ArtifactVisitorComment::query()->forArtifact($artifact->id)->option() as $comment) {
            $comment->removeWithTheRest($artifact);
        }
    }
}
