<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SendVisitorComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Support\AgentOfArtifactAccess;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\VisitorChatWriter;

#[Handles(SendVisitorCommentCommand::class)]
final readonly class SendVisitorCommentHandler extends CommandHandler
{
    public function __construct(
        private LinkSharer $sharer,
        private ActorResolver $actors,
        private VisitorChatWriter $writer,
        private AgentOfArtifactAccess $access,
    ) {}

    /**
     * Writes it to the agent as the words of somebody outside this journal, once however often it is pressed.
     *
     * @param  SendVisitorCommentCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     */
    public function handle(SendVisitorCommentCommand $command, Actor $actor, Artifact $artifact): void
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $agent = $this->actors->actorOf($artifact->actor_id);
        $name = $agent->name();

        $this->access->writableBy($actor, $agent)->getOrThrow(LinkRefused::agentClosed($name));

        foreach (ArtifactVisitorComment::query()->forArtifact($artifact->id)->whereKey($command->commentId)->option() as $comment) {
            $this->writer->write($actor, $agent, $artifact->asResource(), $comment->asResource());

            $comment->handle($artifact);
        }
    }
}
