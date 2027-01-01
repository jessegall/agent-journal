<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SwitchVisitorComments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Support\LinkSharer;

#[Handles(SwitchVisitorCommentsCommand::class)]
final readonly class SwitchVisitorCommentsHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer) {}

    /**
     * Switches at once; an artifact without a link stays as it is.
     *
     * @param  SwitchVisitorCommentsCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     */
    public function handle(SwitchVisitorCommentsCommand $command, Actor $actor, Artifact $artifact): void
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        foreach (ArtifactLink::findById($artifact->id) as $link) {
            $command->isOpen ? $link->openComments($artifact) : $link->closeComments($artifact);
        }
    }
}
